<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('product_type', 16);
            $table->unsignedBigInteger('product_id');
            $table->string('discount_type');
            $table->decimal('discount_value', 15, 2);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['product_type', 'product_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_promotions');
    }
};
