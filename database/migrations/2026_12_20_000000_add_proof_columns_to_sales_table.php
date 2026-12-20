<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->string('proof_path', 255)->nullable()->after('notes');
            $table->string('proof_original_name', 255)->nullable()->after('proof_path');
            $table->string('proof_mime_type', 100)->nullable()->after('proof_original_name');
            $table->unsignedInteger('proof_size_bytes')->nullable()->after('proof_mime_type');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn([
                'proof_path',
                'proof_original_name',
                'proof_mime_type',
                'proof_size_bytes',
            ]);
        });
    }
};
