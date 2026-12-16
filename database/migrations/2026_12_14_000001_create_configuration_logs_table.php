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
        Schema::create('configuration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lamp_id')->nullable()->constrained('lamps')->nullOnDelete();
            $table->foreignId('operation_parameter_id')->nullable()->constrained('operation_parameters')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('profile_name');
            $table->string('summary', 500);
            $table->json('previous_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuration_logs');
    }
};
