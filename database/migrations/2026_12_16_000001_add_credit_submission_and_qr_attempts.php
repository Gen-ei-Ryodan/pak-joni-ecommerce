<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_applications', function (Blueprint $table) {
            $table->timestamp('documents_submitted_at')->nullable();
            $table->timestamp('simulation_published_at')->nullable();
        });

        Schema::create('credit_payment_qr_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_application_id')->constrained()->cascadeOnDelete();
            $table->string('partner_reference', 20)->unique();
            $table->string('reference')->unique();
            $table->string('external_id');
            $table->string('transaction_date', 8);
            $table->decimal('amount', 12, 2);
            $table->text('qr_content');
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_payment_qr_attempts');
        Schema::table('credit_applications', fn (Blueprint $table) => $table->dropColumn([
            'documents_submitted_at', 'simulation_published_at',
        ]));
    }
};
