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
        Schema::create('configuration_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lamp_id')->nullable()->constrained('lamps')->nullOnDelete();
            $table->foreignId('operation_parameter_id')->nullable()->constrained('operation_parameters')->nullOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lamp_code')->nullable();
            $table->string('profile_name');
            $table->string('action')->default('UPDATED');
            $table->json('changed_fields')->nullable();
            $table->json('previous_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['lamp_id', 'recorded_at']);
            $table->index(['operation_parameter_id', 'recorded_at']);
            $table->index(['recorded_at', 'id']);
            $table->index('action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuration_histories');
    }
};
