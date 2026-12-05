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
        Schema::create('fault_notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fault_ticket_id')->constrained('fault_tickets')->cascadeOnDelete();
            $table->string('channel');
            $table->string('recipient')->nullable();
            $table->text('message');
            $table->string('status');
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->text('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['fault_ticket_id', 'created_at']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fault_notification_logs');
    }
};
