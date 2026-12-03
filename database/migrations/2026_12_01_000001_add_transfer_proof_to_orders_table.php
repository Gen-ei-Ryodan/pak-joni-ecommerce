<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'transfer_proof_path')) {
                $table->string('transfer_proof_path')->nullable()->after('ktp_image_path');
            }
            if (! Schema::hasColumn('orders', 'transfer_proof_at')) {
                $table->timestamp('transfer_proof_at')->nullable()->after('transfer_proof_path');
            }
            if (! Schema::hasColumn('orders', 'transfer_verified_at')) {
                $table->timestamp('transfer_verified_at')->nullable()->after('transfer_proof_at');
            }
            if (! Schema::hasColumn('orders', 'transfer_verified_by')) {
                $table->unsignedBigInteger('transfer_verified_by')->nullable()->after('transfer_verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['transfer_proof_path', 'transfer_proof_at', 'transfer_verified_at', 'transfer_verified_by'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
