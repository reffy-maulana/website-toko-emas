<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buybacks', function (Blueprint $table): void {
            $table->id();
            $table->string('buyback_number', 32)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('seller_name', 160);
            $table->string('seller_phone', 40)->nullable();
            $table->string('seller_identity_number', 64)->nullable();
            $table->string('item_name', 160);
            $table->foreignId('gold_purity_id')->nullable()->constrained('gold_purities')->restrictOnDelete();
            $table->string('gold_purity_snapshot', 120);
            $table->decimal('weight_grams', 10, 3);
            $table->unsignedBigInteger('price_per_gram');
            $table->unsignedBigInteger('total_amount');
            $table->string('payment_method', 24);
            $table->string('reference_number', 120)->nullable();
            $table->string('proof_path', 255);
            $table->string('proof_original_name', 255);
            $table->string('proof_mime_type', 100);
            $table->unsignedInteger('proof_size_bytes');
            $table->dateTime('transaction_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('handled_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['transaction_date', 'id']);
            $table->index('seller_name');
            $table->index(['handled_by', 'transaction_date']);
        });

        Schema::create('buyback_sequences', function (Blueprint $table): void {
            $table->date('sequence_date')->primary();
            $table->unsignedInteger('next_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyback_sequences');
        Schema::dropIfExists('buybacks');
    }
};
