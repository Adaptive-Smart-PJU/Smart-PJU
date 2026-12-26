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
        Schema::table('lamps', function (Blueprint $table): void {
            $table->decimal('lamp_lux_value', 8, 2)->nullable()->after('lux_value');
        });

        Schema::table('sensor_readings', function (Blueprint $table): void {
            $table->decimal('lamp_lux_value', 8, 2)->nullable()->after('lux_value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lamps', function (Blueprint $table): void {
            $table->dropColumn('lamp_lux_value');
        });

        Schema::table('sensor_readings', function (Blueprint $table): void {
            $table->dropColumn('lamp_lux_value');
        });
    }
};
