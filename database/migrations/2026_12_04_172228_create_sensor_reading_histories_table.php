<?php

declare(strict_types=1);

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
        Schema::create('sensor_reading_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lamp_id')->nullable()->constrained('lamps')->nullOnDelete();
            $table->foreignId('sensor_reading_id')->nullable()->constrained('sensor_readings')->nullOnDelete();
            $table->string('lamp_code');
            $table->string('controller_device_id')->nullable();
            $table->string('gateway_id')->default('GW-TELU-01');
            $table->string('event_source')->default('GATEWAY_TELEMETRY');
            $table->decimal('lux_value', 8, 2)->default(0.00);
            $table->boolean('activity_detected')->default(false);
            $table->decimal('voltage_volt', 6, 2)->default(220.00);
            $table->decimal('current_ampere', 6, 3)->default(0.000);
            $table->decimal('power_watt', 8, 2)->default(0.00);
            $table->string('power_status')->default('OFF');
            $table->unsignedTinyInteger('intensity_percent')->default(0);
            $table->string('connectivity_status')->default('ONLINE');
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['lamp_id', 'recorded_at']);
            $table->index(['recorded_at', 'id']);
            $table->index('event_source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensor_reading_histories');
    }
};
