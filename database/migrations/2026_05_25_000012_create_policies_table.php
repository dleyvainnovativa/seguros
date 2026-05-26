<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('agent_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->string('policy_number');
            $table->string('policy_type');
            $table->string('status')->default('pending_review');

            $table->date('start_date');
            $table->date('end_date');

            $table->decimal('net_premium', 12, 2);
            $table->decimal('total_premium', 12, 2);
            $table->char('currency', 3)->default('MXN');

            $table->string('payment_period');
            $table->decimal('installment_amount', 12, 2)->nullable();
            $table->unsignedSmallInteger('installments_total')->nullable();

            $table->string('extraction_status')->default('pending');
            $table->json('extraction_raw')->nullable();
            $table->string('source_filename')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->timestamps();
            $table->softDeletes();

            // Same policy number can repeat across different insurers, but not within one.
            $table->unique(['insurance_company_id', 'policy_number']);
            $table->index('client_id');
            $table->index('agent_id');
            $table->index('status');
            $table->index('end_date');
            $table->index('extraction_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
