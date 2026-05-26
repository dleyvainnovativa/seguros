<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            // 'manual'      = agent collects each installment and registers it
            // 'domiciliado' = insurance company auto-charges the client;
            //                 payments are marked paid automatically on due date
            $table->string('tipo_pago')->default('manual')->after('payment_period');

            $table->index('tipo_pago');
        });
    }

    public function down(): void
    {
        Schema::table('policies', function (Blueprint $table) {
            $table->dropIndex(['tipo_pago']);
            $table->dropColumn('tipo_pago');
        });
    }
};
