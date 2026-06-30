<?php

namespace App\Services\Extraction;

use App\Enums\ClientType;
use App\Enums\PaymentPeriod;
use App\Enums\PolicyItemType;
use App\Enums\PolicyType;
use App\Models\InsuranceCompany;
use RuntimeException;

/**
 * Assembles the prompts sent to the AI.
 *
 * Returns a [system, user] pair:
 *   - system: rules + catalogs + schema + example (static across requests
 *             in the same session — benefits from OpenAI prompt caching)
 *   - user:   the document text to extract from (varies per request)
 *
 * Paths are configured in config/ai_extraction.php.
 */
class PromptBuilder
{
    /**
     * @return array{system: string, user: string}
     */
    public function build(string $documentText): array
    {
        return [
            'system' => $this->buildSystemPrompt(),
            'user'   => $this->buildUserPrompt($documentText),
        ];
    }

    public function buildSystemPrompt(): string
    {
        $template = $this->readFile(config('ai_extraction.paths.prompt'));

        return strtr($template, [
            '{{INSURANCE_COMPANIES_JSON}}' => $this->insuranceCompaniesJson(),
            '{{POLICY_TYPES_JSON}}'        => $this->enumCatalogJson(PolicyType::class),
            '{{PAYMENT_PERIODS_JSON}}'     => $this->enumCatalogJson(PaymentPeriod::class),
            '{{POLICY_ITEM_TYPES_JSON}}'   => $this->enumCatalogJson(PolicyItemType::class),
            '{{CLIENT_TYPES_JSON}}'        => $this->enumCatalogJson(ClientType::class),
            '{{SCHEMA_JSON}}'              => $this->readFile(config('ai_extraction.paths.schema')),
            '{{EXAMPLE_OUTPUT_JSON}}'      => $this->readFile(config('ai_extraction.paths.example')),
        ]);
    }

    public function buildUserPrompt(string $documentText): string
    {
        return "Extract the policy data from the following document text. Return ONLY the JSON object that matches the schema. No prose, no markdown fences.\n\n---\n{$documentText}\n---";
    }

    private function readFile(string $absolutePath): string
    {
        if (! is_file($absolutePath)) {
            throw new RuntimeException("Archivo de extracción de IA no encontrado: {$absolutePath}");
        }

        return file_get_contents($absolutePath);
    }

    private function insuranceCompaniesJson(): string
    {
        $companies = InsuranceCompany::active()
            ->select(['id', 'name', 'short_name'])
            ->orderBy('name')
            ->get()
            ->map(fn($c) => [
                'id'         => $c->id,
                'name'       => $c->name,
                'short_name' => $c->short_name,
            ])
            ->all();

        return json_encode($companies, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * @param  class-string<\BackedEnum>  $enumClass
     */
    private function enumCatalogJson(string $enumClass): string
    {
        $catalog = collect($enumClass::cases())
            ->map(fn($case) => [
                'value' => $case->value,
                'label' => method_exists($case, 'label') ? $case->label() : $case->name,
            ])
            ->all();

        return json_encode($catalog, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
