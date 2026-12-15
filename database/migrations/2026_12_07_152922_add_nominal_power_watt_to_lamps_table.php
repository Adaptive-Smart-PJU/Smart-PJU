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
            $table->decimal('nominal_power_watt', 8, 2)->default(100.00)->after('power_watt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lamps', function (Blueprint $table): void {
            $table->dropColumn('nominal_power_watt');
        });
    }
};
