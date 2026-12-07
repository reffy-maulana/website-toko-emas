<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('store_name', 160)->default('Nama Toko');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('receipt_footer', 500)->nullable();
            $table->string('invoice_prefix', 8)->default('INV');
            $table->string('default_receipt_size', 8)->default('80');
            $table->string('default_label_layout', 12)->default('thermal');
            $table->decimal('label_width_mm', 6, 2)->default(50);
            $table->decimal('label_height_mm', 6, 2)->default(25);
            $table->decimal('label_margin_top_mm', 5, 2)->default(1.5);
            $table->decimal('label_margin_right_mm', 5, 2)->default(1.5);
            $table->decimal('label_margin_bottom_mm', 5, 2)->default(1.5);
            $table->decimal('label_margin_left_mm', 5, 2)->default(1.5);
            $table->decimal('label_font_size_pt', 4, 1)->default(7.5);
            $table->string('currency_display', 8)->default('IDR');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
