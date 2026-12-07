<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MILESTONES = ['initial_dp_at', 'documents_sent_at', 'shortfall_paid_at', 'invoice_sent_at', 'refund_completed_at'];

    public function up(): void
    {
        Schema::table('credit_applications', function (Blueprint $table) {
            $table->unsignedInteger('simulation_revision')->default(0);
            $table->decimal('simulation_dp', 15, 2)->nullable();
            $table->decimal('annual_rate', 7, 4)->nullable();
            $table->decimal('additional_fees', 15, 2)->nullable();
            $table->string('refund_reference')->nullable();
            foreach (self::MILESTONES as $column) {
                $table->timestamp($column)->nullable();
            }
        });
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('credit_payments', fn (Blueprint $table) => $table->dropColumn('proof_path'));
        Schema::table('credit_applications', fn (Blueprint $table) => $table->dropColumn([
            ...self::MILESTONES, 'simulation_revision', 'simulation_dp', 'annual_rate', 'additional_fees', 'refund_reference',
        ]));
    }
};
