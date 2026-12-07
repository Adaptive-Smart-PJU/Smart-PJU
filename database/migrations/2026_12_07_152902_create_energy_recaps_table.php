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
        Schema::create('energy_recaps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lamp_id')->nullable()->constrained('lamps')->nullOnDelete();
            $table->string('scope_key');
            $table->string('period_type');
            $table->dateTime('period_start');
            $table->dateTime('period_end');
            $table->unsignedInteger('operating_minutes')->default(0);
            $table->decimal('operating_hours', 10, 4)->default(0.0000);
            $table->unsignedInteger('reading_count')->default(0);
            $table->decimal('nominal_power_watt', 10, 2)->default(100.00);
            $table->decimal('actual_energy_wh', 14, 4)->default(0.0000);
            $table->decimal('actual_energy_kwh', 12, 6)->default(0.000000);
            $table->decimal('baseline_energy_wh', 14, 4)->default(0.0000);
            $table->decimal('baseline_energy_kwh', 12, 6)->default(0.000000);
            $table->decimal('saved_energy_wh', 14, 4)->default(0.0000);
            $table->decimal('saved_energy_kwh', 12, 6)->default(0.000000);
            $table->decimal('saving_percentage', 6, 2)->default(0.00);
            $table->decimal('tariff_per_kwh', 12, 2)->default(1500.00);
            $table->decimal('estimated_cost_actual_idr', 14, 2)->default(0.00);
            $table->decimal('estimated_cost_baseline_idr', 14, 2)->default(0.00);
            $table->decimal('estimated_cost_savings_idr', 14, 2)->default(0.00);
            $table->text('calculation_notes')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['period_type', 'period_start', 'scope_key'], 'energy_recaps_period_scope_unique');
            $table->index(['lamp_id', 'period_type', 'period_start'], 'energy_recaps_lamp_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('energy_recaps');
    }
};
