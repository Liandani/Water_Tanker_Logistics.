<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tariff_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('biaya_tambahan'); // tarif_dasar, biaya_tambahan, diskon
            $table->string('type')->default('addition'); // addition, discount
            $table->string('calculation_type')->default('fixed'); // fixed, per_liter, per_km, percentage
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tariff_schemes');
    }
};
