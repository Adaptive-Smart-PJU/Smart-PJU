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
        Schema::create('fault_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code')->unique();
            $table->foreignId('lamp_id')->constrained('lamps')->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('fault_type')->default('LAMP_FAULT');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('OPEN');
            $table->string('severity')->default('MEDIUM');
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['lamp_id', 'status']);
            $table->index(['status', 'assigned_to']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fault_tickets');
    }
};
