<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();

            $table->string('reminder_type');
            $table->string('channel')->default('in_app');
            $table->timestamp('scheduled_for');
            $table->timestamp('sent_at')->nullable();
            $table->string('status')->default('scheduled');
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->unique(['payment_id', 'reminder_type', 'channel'], 'reminders_unique_per_payment');
            $table->index(['status', 'scheduled_for']);
            $table->index('agent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
