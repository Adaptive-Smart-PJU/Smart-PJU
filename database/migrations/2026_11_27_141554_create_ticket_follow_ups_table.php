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
        Schema::create('ticket_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fault_ticket_id')->constrained('fault_tickets')->cascadeOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('inspection_result');
            $table->text('repair_action')->nullable();
            $table->string('replaced_components')->nullable();
            $table->string('status_after')->default('IN_PROGRESS');
            $table->timestamp('inspected_at');
            $table->timestamps();

            $table->index(['fault_ticket_id', 'inspected_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_follow_ups');
    }
};
