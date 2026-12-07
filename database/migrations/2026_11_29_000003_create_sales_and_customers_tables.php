<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_code', 32)->unique();
            $table->string('name', 160);
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('phone');
        });

        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 32)->nullable()->unique();
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('customer_name_snapshot', 160)->nullable();
            $table->string('customer_phone_snapshot', 40)->nullable();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('transaction_date')->nullable()->index();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('order_discount_amount')->default(0);
            $table->unsignedBigInteger('grand_total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('change_amount')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->dateTime('refund_confirmed_at')->nullable();
            $table->dateTime('items_returned_at')->nullable();
            $table->timestamps();

            $table->index(['cashier_id', 'status', 'created_at']);
            $table->index(['customer_id', 'status', 'transaction_date']);
        });

        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->string('sku_snapshot', 40);
            $table->string('item_name_snapshot', 160);
            $table->string('category_snapshot', 120);
            $table->string('gold_purity_snapshot', 120);
            $table->decimal('weight_grams_snapshot', 10, 3);
            $table->unsignedBigInteger('purchase_cost_snapshot')->nullable();
            $table->string('pricing_type_snapshot', 20);
            $table->unsignedBigInteger('gold_price_per_gram_snapshot')->nullable();
            $table->unsignedBigInteger('making_fee_snapshot')->default(0);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->timestamps();

            $table->unique(['sale_id', 'inventory_item_id'], 'sale_items_sale_inventory_unique');
            $table->index('inventory_item_id');
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->unique()->constrained('sales')->restrictOnDelete();
            $table->string('payment_method', 24);
            $table->unsignedBigInteger('amount');
            $table->string('reference_number', 120)->nullable();
            $table->string('status', 20)->default('recorded');
            $table->dateTime('paid_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['payment_method', 'paid_at']);
        });

        Schema::create('invoice_sequences', function (Blueprint $table): void {
            $table->date('sequence_date')->primary();
            $table->unsignedInteger('next_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_sequences');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('customers');
    }
};
