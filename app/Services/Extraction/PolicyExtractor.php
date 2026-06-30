<?php

namespace App\Services\Extraction;

use Illuminate\Support\Facades\Log;
use OpenAI;
use OpenAI\Client;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use RuntimeException;

/**
 * Orchestrates a single text-to-structured-data extraction:
 *
 *   1. Build system + user prompts via PromptBuilder
 *   2. Send to OpenAI chat completions
 *   3. Strip markdown fences (defensive)
 *   4. Decode JSON
 *   5. Validate against schema.json
 *   6. Return an ExtractionResult
 *
 * Never touches the DB. The caller decides what to do with the result.
 */
class PolicyExtractor
{
    private Client $openAi;

    public function __construct(
        private readonly PromptBuilder $promptBuilder,
        ?Client $openAi = null,
    ) {
        $this->openAi = $openAi ?? OpenAI::client(config('ai_extraction.api_key'));
    }

    public function extract(string $documentText): ExtractionResult
    {
        $prompts = $this->promptBuilder->build($documentText);
        $raw = '';

        try {
            $response = $this->openAi->chat()->create([
                'model'       => config('ai_extraction.model'),
                'temperature' => config('ai_extraction.temperature'),
                'messages'    => [
                    ['role' => 'system', 'content' => $prompts['system']],
                    ['role' => 'user',   'content' => $prompts['user']],
                ],
                'response_format' => ['type' => 'json_object'],
            ]);

            $raw = (string) ($response->choices[0]->message->content ?? '');
        } catch (\Throwable $e) {
            Log::error('OpenAI extraction call failed', ['error' => $e->getMessage()]);

            return ExtractionResult::failure(
                errors: ['OpenAI API call failed: ' . $e->getMessage()],
                raw: $raw,
            );
        }

        $cleaned = $this->stripFences($raw);
        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            return ExtractionResult::failure(
                errors: ['Response is not valid JSON: ' . json_last_error_msg()],
                raw: $raw,
            );
        }

        $validationErrors = $this->validateAgainstSchema($decoded);
        if (! empty($validationErrors)) {
            return ExtractionResult::failure(
                errors: $validationErrors,
                raw: $raw,
                data: $decoded,
            );
        }

        return ExtractionResult::success($decoded, $raw);
    }

    /**
     * Strip ```json ... ``` fences when the model ignores response_format.
     */
    private function stripFences(string $content): string
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
        $content = preg_replace('/\s*```$/', '', $content);

        return trim($content);
    }

    /**
     * @return array<int, string>  Empty array means valid.
     */
    private function validateAgainstSchema(array $decoded): array
    {
        $schemaPath = config('ai_extraction.paths.schema');

        if (! is_file($schemaPath)) {
            throw new RuntimeException("Archivo de esquema no encontrado: {$schemaPath}");
        }

        $schema = json_decode(file_get_contents($schemaPath));

        $validator = new Validator();
        $result = $validator->validate(
            data: json_decode(json_encode($decoded)),
            schema: $schema,
        );

        if ($result->isValid()) {
            return [];
        }

        $formatter = new ErrorFormatter();
        $errors = $formatter->formatFlat($result->error());

        return is_array($errors) ? $errors : [$errors];
    }
}
