<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // database/migrations/{timestamp}_create_solar_readings_table.php
    public function up()
    {
    Schema::create('solar_readings', function (Blueprint $table) {
        $table->id();
        $table->float('voltage1', 8, 2); // Tegangan 1 (V)
        $table->float('voltage2', 8, 2); // Tegangan 2 (V)
        $table->float('voltage3', 8, 2); // Tegangan 2 (V)
        $table->float('current1', 8, 2); // Arus 1 (A)
        $table->float('current2', 8, 2); // Arus 2 (A)
        $table->float('current3', 8, 2); // Arus 2 (A)
        $table->float('temperature', 8, 2); // Suhu (°C)
        $table->float('light_intensity', 8, 2); // Intensitas cahaya (lux)
        $table->float('wind_speed', 8, 2); // Kecepatan angin (m/s)
        $table->float('power_output', 8, 2)->nullable(); // Daya output (W)
        $table->float('efficiency', 8, 2)->nullable(); // Efisiensi (%)
        $table->timestamp('reading_time')->useCurrent();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solar_readings');
    }
};