<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained()->cascadeOnDelete();
            $table->string('item_type');
            $table->string('description');
            $table->decimal('insured_amount', 14, 2)->nullable();
            $table->json('details')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['policy_id', 'item_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_items');
    }
};
