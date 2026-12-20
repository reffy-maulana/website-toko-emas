<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->unsignedInteger('quantity')->default(1)->after('weight_grams');
            $table->string('unit', 20)->default('pcs')->after('quantity');
            $table->boolean('is_active')->default(true)->after('status');
            $table->index(['is_active', 'quantity']);
        });

        DB::table('inventory_items')->where('status', 'sold')->update([
            'quantity' => 0,
            'is_active' => true,
        ]);
        DB::table('inventory_items')->whereIn('status', ['inactive', 'damaged'])->update([
            'is_active' => false,
        ]);

        Schema::table('sale_items', function (Blueprint $table): void {
            $table->unsignedInteger('quantity')->default(1)->after('weight_grams_snapshot');
            $table->string('unit_snapshot', 20)->default('pcs')->after('quantity');
        });

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->unsignedInteger('previous_quantity')->nullable()->after('new_status');
            $table->unsignedInteger('new_quantity')->nullable()->after('previous_quantity');
            $table->integer('quantity_delta')->default(0)->after('new_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropColumn(['previous_quantity', 'new_quantity', 'quantity_delta']);
        });

        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn(['quantity', 'unit_snapshot']);
        });

        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->dropIndex(['is_active', 'quantity']);
            $table->dropColumn(['quantity', 'unit', 'is_active']);
        });
    }
};
