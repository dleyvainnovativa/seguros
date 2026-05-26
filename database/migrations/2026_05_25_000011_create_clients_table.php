<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('client_type')->default('individual');
            $table->string('full_name');
            $table->string('tax_id')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('phone_alt')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('address_line')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // The matching key: an agent can't have two clients with the same RFC.
            // Nullable tax_id is allowed (no unique violation on multiple NULLs in MySQL/Postgres).
            $table->unique(['agent_id', 'tax_id']);
            $table->index('tax_id');
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
