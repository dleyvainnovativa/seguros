<?php

namespace App\DTOs;

use App\Models\Client;
use App\Models\Policy;

/**
 * The output of persisting a successful AI extraction:
 * what was created, what was reused, what needs the agent's attention.
 */
final class PersistedExtraction
{
    public function __construct(
        public readonly Policy $policy,
        public readonly Client $client,
        public readonly bool $clientWasCreated,
        public readonly bool $insuranceCompanyWasCreated,
        public readonly int $itemsCreated,
        public readonly int $paymentsCreated,
        public readonly bool $needsReview,
        public readonly bool $isRenewal = false,
        public readonly ?int $renewsFromPolicyId = null,
    ) {}
}
