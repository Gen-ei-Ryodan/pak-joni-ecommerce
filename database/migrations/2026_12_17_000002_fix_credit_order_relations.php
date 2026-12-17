<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Keep the original order ID for existing applications whose order was deleted.
        if (! Schema::hasColumn('credit_applications', 'missing_order_id')) {
            Schema::table('credit_applications', function (Blueprint $table) {
                $table->unsignedBigInteger('missing_order_id')->nullable();
            });
        }

        DB::statement('ALTER TABLE credit_applications ENGINE=InnoDB');
        DB::statement('ALTER TABLE credit_payments ENGINE=InnoDB');
        DB::statement('ALTER TABLE credit_applications MODIFY order_id BIGINT UNSIGNED NULL');
        DB::statement('UPDATE credit_applications c LEFT JOIN orders o ON o.id = c.order_id SET c.missing_order_id = c.order_id, c.order_id = NULL WHERE c.order_id IS NOT NULL AND o.id IS NULL');

        $constraints = DB::select("SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL AND ((TABLE_NAME = 'credit_applications' AND COLUMN_NAME = 'order_id') OR (TABLE_NAME = 'credit_payments' AND COLUMN_NAME = 'credit_application_id'))");
        $existing = collect($constraints)->pluck('TABLE_NAME')->all();
        if (! in_array('credit_applications', $existing, true)) {
            DB::statement('ALTER TABLE credit_applications ADD CONSTRAINT credit_applications_order_fk FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE');
        }
        if (! in_array('credit_payments', $existing, true)) {
            DB::statement('ALTER TABLE credit_payments ADD CONSTRAINT credit_payments_application_fk FOREIGN KEY (credit_application_id) REFERENCES credit_applications(id) ON DELETE CASCADE');
        }
    }

    public function down(): void
    {
        // Preserving historical data and referential integrity is intentional.
    }
};
