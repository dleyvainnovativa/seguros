<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // True only when tax_id is the full 13 chars (individual) or 12 (company).
            // False = partial RFC pulled from a policy with truncated/missing homoclave.
            // The review screen prompts the agent to complete it.
            $table->boolean('tax_id_complete')->default(false)->after('tax_id');

            $table->index('tax_id_complete');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['tax_id_complete']);
            $table->dropColumn('tax_id_complete');
        });
    }
};
