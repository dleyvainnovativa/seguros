<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Extraction\DocumentTextExtractor;
use App\Services\Extraction\ExtractionPersister;
use App\Services\Extraction\PolicyExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PolizaController extends Controller
{
    public function __construct(
        private readonly DocumentTextExtractor $textExtractor,
        private readonly PolicyExtractor $policyExtractor,
        private readonly ExtractionPersister $persister,
    ) {}

    /**
     * POST /api/poliza/extract
     *
     * Upload a PDF or DOCX policy. The endpoint runs text extraction,
     * AI structuring, schema validation, and DB persistence — all in
     * one synchronous call. Returns the created policy with relations.
     */
    public function extract(Request $request): JsonResponse
    {
        $request->validate([
            'poliza' => 'required|file|mimes:pdf,doc,docx|max:10240',
        ]);

        $agent = $request->user();

        try {
            // Step 1 — file to text
            $documentText = $this->textExtractor->fromUpload($request->file('poliza'));

            // Step 2 — text to structured data via AI
            $result = $this->policyExtractor->extract($documentText);
        } catch (\RuntimeException $e) {
            // Input-related failures (unreadable PDF, empty extraction, bad encoding).
            // Not a server error — the user's file is the problem.
            Log::warning('Document extraction failed', [
                'error' => $e->getMessage(),
                'file'  => $request->file('poliza')?->getClientOriginalName(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            // Anything else is a real server error.
            Log::error('Policy extraction failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file'  => $request->file('poliza')?->getClientOriginalName(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error inesperado durante la extracción.',
            ], 500);
        }

        // AI returned, but the payload is bad or schema validation failed.
        if (! $result->valid) {
            return response()->json([
                'success' => false,
                'message' => 'La extracción mediante IA no pasó la validación.',
                'errors'  => $result->errors,
                'data'    => $result->data,
                'raw'     => $result->raw,
            ], 422);
        }

        // Step 3 — persist to DB
        try {
            $persisted = $this->persister->persist(
                result: $result,
                agent: $agent,
                sourceFilename: $request->file('poliza')->getClientOriginalName(),
            );
        } catch (\Throwable $e) {
            Log::error('Policy persistence failed', [
                'error' => $e->getMessage(),
                'data'  => $result->data,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo guardar la póliza: ' . $e->getMessage(),
                'data'    => $result->data, // return what was extracted so the agent can save manually
            ], 422);
        }

        return response()->json([
            'success'      => true,
            'needs_review' => $persisted->needsReview,
            'confidence'   => $result->confidence,
            'meta' => [
                'client_was_created'            => $persisted->clientWasCreated,
                'insurance_company_was_created' => $persisted->insuranceCompanyWasCreated,
                'items_created'                 => $persisted->itemsCreated,
                'payments_created'              => $persisted->paymentsCreated,
                'is_renewal'                    => $persisted->isRenewal,
                'renews_from_policy_id'         => $persisted->renewsFromPolicyId,
            ],
            'policy' => $persisted->policy,
        ], 201);
    }
}
