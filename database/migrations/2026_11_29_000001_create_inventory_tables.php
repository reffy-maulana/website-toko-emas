<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->uuid('qr_token')->unique();
            $table->string('name', 160);
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('gold_purity_id')->constrained('gold_purities')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->decimal('weight_grams', 10, 3);
            $table->unsignedBigInteger('purchase_cost')->nullable();
            $table->string('pricing_type', 20);
            $table->unsignedBigInteger('fixed_selling_price')->nullable();
            $table->unsignedBigInteger('total_selling_price_override')->nullable();
            $table->unsignedBigInteger('making_fee')->default(0);
            $table->string('image_path')->nullable();
            $table->dateTime('received_at')->index();
            $table->string('status', 20)->default('available')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['category_id', 'status']);
            $table->index(['gold_purity_id', 'status']);
            $table->index(['supplier_id', 'status']);
            $table->index(['received_at', 'status']);
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->string('movement_type', 30)->index();
            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->nullableMorphs('reference');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['inventory_item_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_items');
    }
};
