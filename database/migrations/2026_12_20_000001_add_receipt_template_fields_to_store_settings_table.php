<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('receipt_tagline', 160)->nullable()->after('receipt_footer');
            $table->string('receipt_instagram', 80)->nullable()->after('receipt_tagline');
            $table->text('receipt_purchase_notes')->nullable()->after('receipt_instagram');
            $table->text('receipt_sale_statement')->nullable()->after('receipt_purchase_notes');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'receipt_tagline',
                'receipt_instagram',
                'receipt_purchase_notes',
                'receipt_sale_statement',
            ]);
        });
    }
};
