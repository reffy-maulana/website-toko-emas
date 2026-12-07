<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('gold_purities', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->decimal('karat', 5, 2);
            $table->decimal('purity_percentage', 5, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index('karat');
        });

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('gold_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gold_purity_id')->constrained('gold_purities')->restrictOnDelete();
            $table->unsignedBigInteger('selling_price_per_gram');
            $table->dateTime('effective_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['gold_purity_id', 'effective_at'], 'gold_prices_purity_effective_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_prices');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('gold_purities');
        Schema::dropIfExists('categories');
    }
};
