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
            throw new RuntimeException('No se puede persistir un resultado de extracción inválido.');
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

            $previousTerm = $this->resolveRenewalOrDuplicate(
                companyId: $company->id,
                policyNumber: $data['policy']['policy_number'],
                startDate: $data['policy']['start_date'],
                endDate: $data['policy']['end_date'],
            );

            $policy = $this->createPolicy(
                client: $client,
                company: $company,
                agent: $agent,
                policyData: $data['policy'],
                extractionRaw: $result->data,
                sourceFilename: $sourceFilename,
                needsReview: $needsReview,
                renewsFrom: $previousTerm,
            );

            // If this is a renewal, mark the previous term as renewed.
            // Its payment history stays intact; any still-unpaid installments
            // remain owed and keep surfacing on the dashboard.
            if ($previousTerm) {
                $previousTerm->update(['status' => PolicyStatus::Renewed->value]);
            }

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
                isRenewal: $previousTerm !== null,
                renewsFromPolicyId: $previousTerm?->id,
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
                'No se pudo resolver la compañía aseguradora: faltan tanto insurance_company_id como insurance_company_name_raw.'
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

    /**
     * Decide whether an incoming policy is a brand-new policy, a renewal of
     * an existing term, or a true duplicate.
     *
     * Rules (scoped to insurer + policy number + agent's clients):
     *  - No existing policy with this number  → new policy (returns null).
     *  - Existing policy whose term OVERLAPS the incoming term → true
     *    duplicate, throw. (Same number, same period = re-upload mistake.)
     *  - Existing policy whose term is entirely BEFORE the incoming term
     *    → renewal. Returns the most recent prior term to link to.
     *  - Incoming term is entirely before an existing term → out-of-order
     *    upload (e.g. uploading last year's doc after this year's). We allow
     *    it but link the EXISTING newer one back is messy, so we treat it as
     *    a duplicate to avoid corrupting the chain. (Rare; agent can fix.)
     *
     * @return Policy|null  The previous term to link from, or null if new.
     */
    private function resolveRenewalOrDuplicate(
        int $companyId,
        string $policyNumber,
        string $startDate,
        string $endDate,
    ): ?Policy {
        $existing = Policy::where('insurance_company_id', $companyId)
            ->where('policy_number', $policyNumber)
            ->orderByDesc('end_date')
            ->get();

        if ($existing->isEmpty()) {
            return null; // brand-new policy
        }

        $newStart = \Carbon\Carbon::parse($startDate);
        $newEnd   = \Carbon\Carbon::parse($endDate);

        foreach ($existing as $term) {
            $termStart = \Carbon\Carbon::parse($term->start_date);
            $termEnd   = \Carbon\Carbon::parse($term->end_date);

            // Overlap test: two ranges overlap if each starts STRICTLY before
            // the other ends. We use strict comparison on the shared boundary
            // because the standard Mexican renewal starts the same day the
            // previous term ends (e.g. prev ends 2026-04-01, renewal starts
            // 2026-04-01) — that shared day is a renewal, not an overlap.
            $overlaps = $newStart->lt($termEnd) && $termStart->lt($newEnd);

            if ($overlaps) {
                throw new RuntimeException(
                    "La póliza {$policyNumber} ya existe para esta aseguradora con un periodo superpuesto "
                        . "({$term->start_date->toDateString()} – {$term->end_date->toDateString()}). "
                        . "Esto parece una carga duplicada, no una renovación."
                );
            }
        }

        // No overlap with any existing term → it's a renewal.
        // Link to the most recent prior term (the one with the latest end_date
        // that ends on/before the new term starts).
        $previous = $existing
            ->filter(fn($t) => \Carbon\Carbon::parse($t->end_date)->lte($newStart))
            ->sortByDesc('end_date')
            ->first();

        // If every existing term is in the FUTURE relative to this one (we're
        // uploading an older term after a newer one), there's no clean prior
        // to link from. Link to nothing rather than corrupt the chain.
        return $previous;
    }

    private function createPolicy(
        Client $client,
        InsuranceCompany $company,
        User $agent,
        array $policyData,
        array $extractionRaw,
        ?string $sourceFilename,
        bool $needsReview,
        ?Policy $renewsFrom = null,
    ): Policy {
        return Policy::create([
            'client_id'            => $client->id,
            'insurance_company_id' => $company->id,
            'agent_id'             => $agent->id,
            'created_by'           => $agent->id,
            'renews_from_policy_id' => $renewsFrom?->id,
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
