<?php

namespace App\Services\Extraction;

use App\DTOs\PersistedExtraction;
use App\Enums\ExtractionStatus;
use App\Enums\PolicyStatus;
use App\Models\Client;
use App\Models\InsuranceCompany;
use App\Models\Policy;
use App\Models\User;
use App\Services\Payments\PaymentScheduleGenerator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Takes a validated ExtractionResult and persists it to the database.
 *
 * Responsibilities:
 *   1. Resolve insurance_company (find by id, fallback to firstOrCreate by raw name)
 *   2. Find-or-create client by tax_id within the agent's portfolio
 *   3. Create the policy with appropriate status
 *   4. Create policy_items
 *   5. Generate payment schedule
 *
 * Everything runs in a single DB transaction. If any step fails, nothing
 * is saved. The whole operation is idempotent against a duplicate policy
 * number — see the check before insertion.
 */
class ExtractionPersister
{
    public function __construct(
        private readonly PaymentScheduleGenerator $scheduleGenerator,
    ) {}

    public function persist(
        ExtractionResult $result,
        User $agent,
        ?string $sourceFilename = null,
    ): PersistedExtraction {
        if (! $result->valid || $result->data === null) {
            throw new RuntimeException('Cannot persist an invalid extraction result.');
        }

        $reviewThreshold = (float) config('ai_extraction.review_threshold');

        // Partial RFCs always go to review, regardless of AI confidence.
        // The agent needs to complete the homoclave before the policy is
        // truly "active" — otherwise SAT-related reports will be wrong.
        $hasIncompleteRfc = ($result->data['client']['tax_id'] ?? null) !== null
            && ! ($result->data['client']['tax_id_complete'] ?? false);

        $needsReview = $result->needsReview($reviewThreshold) || $hasIncompleteRfc;

        return DB::transaction(function () use ($result, $agent, $sourceFilename, $needsReview) {
            $data = $result->data;

            [$company, $companyWasCreated] = $this->resolveInsuranceCompany($data['policy']);
            [$client,  $clientWasCreated]  = $this->resolveClient($data['client'], $agent);

            $this->guardAgainstDuplicate($company->id, $data['policy']['policy_number']);

            $policy = $this->createPolicy(
                client: $client,
                company: $company,
                agent: $agent,
                policyData: $data['policy'],
                extractionRaw: $result->data,
                sourceFilename: $sourceFilename,
                needsReview: $needsReview,
            );

            $itemsCreated = $this->createPolicyItems($policy, $data['policy_items']);
            $paymentsCreated = $this->createPaymentSchedule($policy);

            return new PersistedExtraction(
                policy: $policy->fresh(['client', 'insuranceCompany', 'items', 'payments']),
                client: $client,
                clientWasCreated: $clientWasCreated,
                insuranceCompanyWasCreated: $companyWasCreated,
                itemsCreated: $itemsCreated,
                paymentsCreated: $paymentsCreated,
                needsReview: $needsReview,
            );
        });
    }

    /**
     * @return array{0: InsuranceCompany, 1: bool}  [company, wasCreated]
     */
    private function resolveInsuranceCompany(array $policyData): array
    {
        // Happy path — AI matched it against the catalog.
        if (! empty($policyData['insurance_company_id'])) {
            $company = InsuranceCompany::find($policyData['insurance_company_id']);
            if ($company) {
                return [$company, false];
            }
        }

        // Fallback — AI couldn't match. Create from the raw name.
        // The agent can rename/merge later if needed.
        $rawName = trim($policyData['insurance_company_name_raw'] ?? '');
        if ($rawName === '') {
            throw new RuntimeException(
                'Cannot resolve insurance company: both insurance_company_id and insurance_company_name_raw are missing.'
            );
        }

        $existing = InsuranceCompany::where('name', $rawName)->first();
        if ($existing) {
            return [$existing, false];
        }

        $company = InsuranceCompany::create([
            'name'   => $rawName,
            'active' => true,
        ]);

        return [$company, true];
    }

    /**
     * @return array{0: Client, 1: bool}  [client, wasCreated]
     */
    private function resolveClient(array $clientData, User $agent): array
    {
        $taxId = $clientData['tax_id'] ?? null;
        $taxIdComplete = (bool) ($clientData['tax_id_complete'] ?? false);

        if ($taxId) {
            $existing = Client::matchingTaxId($agent->id, $taxId)->first();
            if ($existing) {
                $this->backfillClientFields($existing, $clientData);
                return [$existing, false];
            }
        }

        $client = Client::create([
            'agent_id'        => $agent->id,
            'client_type'     => $clientData['client_type'] ?? 'individual',
            'full_name'       => $clientData['full_name'],
            'tax_id'          => $taxId,
            'tax_id_complete' => $taxIdComplete,
            'email'           => $clientData['email'] ?? null,
            'phone'           => $clientData['phone'] ?? null,
            'phone_alt'       => $clientData['phone_alt'] ?? null,
            'birth_date'      => $clientData['birth_date'] ?? null,
            'address_line'    => $clientData['address_line'] ?? null,
            'city'            => $clientData['city'] ?? null,
            'state'           => $clientData['state'] ?? null,
            'postal_code'     => $clientData['postal_code'] ?? null,
        ]);

        return [$client, true];
    }

    /**
     * Fill in fields on an existing client that the AI just picked up
     * from a newer policy — but never overwrite data the agent already
     * has (their manual edits win).
     *
     * Special case: if the existing client has a partial RFC and the new
     * extraction has the complete one, upgrade it. Same person, better data.
     */
    private function backfillClientFields(Client $client, array $clientData): void
    {
        $fillable = [
            'email',
            'phone',
            'phone_alt',
            'birth_date',
            'address_line',
            'city',
            'state',
            'postal_code'
        ];

        $updates = [];
        foreach ($fillable as $field) {
            if (empty($client->{$field}) && ! empty($clientData[$field] ?? null)) {
                $updates[$field] = $clientData[$field];
            }
        }

        // Upgrade partial RFC to complete RFC if the new one is fuller
        // AND starts with the same prefix (sanity check it's the same person).
        $newTaxId = $clientData['tax_id'] ?? null;
        $newComplete = (bool) ($clientData['tax_id_complete'] ?? false);
        if (
            ! $client->tax_id_complete
            && $newComplete
            && $newTaxId
            && $client->tax_id
            && str_starts_with($newTaxId, $client->tax_id)
        ) {
            $updates['tax_id'] = $newTaxId;
            $updates['tax_id_complete'] = true;
        }

        if (! empty($updates)) {
            $client->update($updates);
        }
    }

    private function guardAgainstDuplicate(int $companyId, string $policyNumber): void
    {
        $exists = Policy::where('insurance_company_id', $companyId)
            ->where('policy_number', $policyNumber)
            ->exists();

        if ($exists) {
            throw new RuntimeException(
                "Policy {$policyNumber} already exists for insurance company #{$companyId}."
            );
        }
    }

    private function createPolicy(
        Client $client,
        InsuranceCompany $company,
        User $agent,
        array $policyData,
        array $extractionRaw,
        ?string $sourceFilename,
        bool $needsReview,
    ): Policy {
        return Policy::create([
            'client_id'            => $client->id,
            'insurance_company_id' => $company->id,
            'agent_id'             => $agent->id,
            'created_by'           => $agent->id,
            'policy_number'        => $policyData['policy_number'],
            'policy_type'          => $policyData['policy_type'],
            'status'               => $needsReview
                ? PolicyStatus::PendingReview->value
                : PolicyStatus::Active->value,
            'start_date'           => $policyData['start_date'],
            'end_date'             => $policyData['end_date'],
            'net_premium'          => $policyData['net_premium'],
            'total_premium'        => $policyData['total_premium'],
            'currency'             => $policyData['currency'] ?? 'MXN',
            'payment_period'       => $policyData['payment_period'],
            'tipo_pago'            => $policyData['tipo_pago'] ?? 'manual',
            'installment_amount'   => $policyData['installment_amount'] ?? null,
            'first_payment_amount' => $policyData['first_payment_amount'] ?? null,
            'subsequent_payment_amount' => $policyData['subsequent_payment_amount'] ?? null,
            'installments_total'   => $policyData['installments_total'] ?? null,
            'extraction_status'    => $needsReview
                ? ExtractionStatus::NeedsReview->value
                : ExtractionStatus::Done->value,
            'extraction_raw'       => $extractionRaw,
            'source_filename'      => $sourceFilename,
            'notes'                => $policyData['notes'] ?? null,
        ]);
    }

    private function createPolicyItems(Policy $policy, array $items): int
    {
        $rows = [];
        foreach ($items as $index => $item) {
            $rows[] = [
                'item_type'      => $item['item_type'],
                'description'    => $item['description'],
                'insured_amount' => $item['insured_amount'] ?? null,
                'details'        => $item['details'] ?? null,
                'sort_order'     => $index,
            ];
        }

        if (empty($rows)) {
            return 0;
        }

        $policy->items()->createMany($rows);
        return count($rows);
    }

    private function createPaymentSchedule(Policy $policy): int
    {
        $payments = $this->scheduleGenerator->generate($policy);

        if (empty($payments)) {
            return 0;
        }

        $policy->payments()->createMany($payments);
        return count($payments);
    }
}
