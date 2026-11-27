<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('credit_applications', 'initial_dp_amount')) {
                $table->decimal('initial_dp_amount', 15, 2)->default(0)->after('dp_amount');
            }
            if (! Schema::hasColumn('credit_applications', 'leasing_dp_amount')) {
                $table->decimal('leasing_dp_amount', 15, 2)->nullable()->after('initial_dp_amount');
            }
            if (! Schema::hasColumn('credit_applications', 'dp_shortfall_amount')) {
                $table->decimal('dp_shortfall_amount', 15, 2)->nullable()->after('leasing_dp_amount');
            }
            if (! Schema::hasColumn('credit_applications', 'leasing_settlement_amount')) {
                $table->decimal('leasing_settlement_amount', 15, 2)->nullable()->after('dp_shortfall_amount');
            }
            if (! Schema::hasColumn('credit_applications', 'credit_tenor')) {
                $table->unsignedInteger('credit_tenor')->nullable()->after('leasing_settlement_amount');
            }
            if (! Schema::hasColumn('credit_applications', 'monthly_installment')) {
                $table->decimal('monthly_installment', 15, 2)->nullable()->after('credit_tenor');
            }
            if (! Schema::hasColumn('credit_applications', 'simulation_approved_at')) {
                $table->timestamp('simulation_approved_at')->nullable()->after('monthly_installment');
            }
            if (! Schema::hasColumn('credit_applications', 'documents')) {
                $table->json('documents')->nullable()->after('simulation_approved_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('credit_applications', function (Blueprint $table) {
            $table->dropColumn([
                'initial_dp_amount',
                'leasing_dp_amount',
                'dp_shortfall_amount',
                'leasing_settlement_amount',
                'credit_tenor',
                'monthly_installment',
                'simulation_approved_at',
                'documents',
            ]);
        });
    }
};
