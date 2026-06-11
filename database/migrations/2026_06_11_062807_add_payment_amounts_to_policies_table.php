<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            // For Mexican policies with an unequal schedule:
            // a larger "Pago Inicial" followed by smaller "Pagos Subsecuentes".
            // Both null = uniform schedule (use installment_amount).
            $table->decimal('first_payment_amount', 12, 2)->nullable()->after('installment_amount');
            $table->decimal('subsequent_payment_amount', 12, 2)->nullable()->after('first_payment_amount');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropColumn(['first_payment_amount', 'subsequent_payment_amount']);
        });
    }
};
