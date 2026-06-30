<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            // Points to the immediately previous term of the same policy number.
            // NULL = original term (no prior). A policy renewed twice forms a
            // chain: original ← renewal1 ← renewal2.
            $table->foreignId('renews_from_policy_id')
                ->nullable()
                ->after('created_by')
                ->constrained('policies')
                ->nullOnDelete();

            $table->index('renews_from_policy_id');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('renews_from_policy_id');
        });
    }
};
