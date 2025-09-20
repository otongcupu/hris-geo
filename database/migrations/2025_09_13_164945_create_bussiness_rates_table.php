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
        Schema::create('business_trip_rates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique(); // contoh: "Dalam Kota", "Luar Kota Jawa", dll
            $table->decimal('daily_pocket', 12, 2);     // uang saku / hari
            $table->decimal('daily_meal', 12, 2);       // uang makan / hari
            $table->decimal('daily_transport', 12, 2)->default(0); // transport / hari (boleh 0)
            $table->decimal('hotel_cap', 12, 2)->nullable();        // plafon / malam (opsional)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_trip_rates');
    }
};
