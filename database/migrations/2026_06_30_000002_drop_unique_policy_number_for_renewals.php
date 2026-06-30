<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renewals reuse (insurance_company_id, policy_number) for a new term, so
     * the original UNIQUE constraint must go. Renewal-vs-duplicate logic now
     * lives in the app layer (ExtractionPersister::resolveRenewalOrDuplicate).
     *
     * MySQL gotcha: the unique index on (insurance_company_id, policy_number)
     * is ALSO being used by the insurance_company_id foreign key (because that
     * column is the index's leftmost column). MySQL won't drop an index a FK
     * depends on. So we must:
     *   1. give insurance_company_id its OWN standalone index (a new home for
     *      the FK to lean on),
     *   2. then drop the unique index,
     *   3. re-add a plain composite index for lookups.
     */
    public function up(): void
    {
        // 1. Standalone index so the FK on insurance_company_id has an index
        //    that starts with that column, independent of the unique one.
        if (! $this->indexExists('policies', 'policies_insurance_company_id_index')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->index('insurance_company_id', 'policies_insurance_company_id_index');
            });
        }

        // 2. Now the unique index is no longer the only candidate for the FK,
        //    so MySQL will allow dropping it.
        if ($this->indexExists('policies', 'policies_insurance_company_id_policy_number_unique')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropUnique('policies_insurance_company_id_policy_number_unique');
            });
        }

        // 3. Re-add a NON-unique composite index for fast lookups by
        //    (insurer, policy number) — used by the renewal resolver.
        if (! $this->indexExists('policies', 'policies_company_number_index')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->index(['insurance_company_id', 'policy_number'], 'policies_company_number_index');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('policies', 'policies_company_number_index')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropIndex('policies_company_number_index');
            });
        }

        if (! $this->indexExists('policies', 'policies_insurance_company_id_policy_number_unique')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->unique(['insurance_company_id', 'policy_number']);
            });
        }

        // Drop the standalone index we added (the unique one again covers the FK).
        if ($this->indexExists('policies', 'policies_insurance_company_id_index')) {
            Schema::table('policies', function (Blueprint $table) {
                $table->dropIndex('policies_insurance_company_id_index');
            });
        }
    }

    /**
     * Check whether a named index exists on a table (MySQL).
     */
    private function indexExists(string $table, string $index): bool
    {
        $database = DB::getDatabaseName();

        $result = DB::selectOne(
            'SELECT COUNT(1) AS c
             FROM information_schema.statistics
             WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $table, $index]
        );

        return (int) ($result->c ?? 0) > 0;
    }
};
