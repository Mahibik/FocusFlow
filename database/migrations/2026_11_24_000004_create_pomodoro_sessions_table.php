<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pomodoro_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Deleting a task must never delete focus history (PRD 4.3 / 6.9).
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_type', 20);                  // focus | short_break | long_break
            $table->string('status', 20)->default('running');    // running | paused | completed | interrupted
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds');          // planned length
            $table->unsignedInteger('focused_seconds')->default(0); // seconds the timer actually ran
            $table->unsignedInteger('paused_seconds')->default(0);
            // State-machine checkpoints used to rebuild the timer after a
            // refresh or device sleep (PRD 4.4 "Timer recovery").
            $table->dateTime('paused_at')->nullable();
            $table->dateTime('last_resumed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'session_type', 'status', 'ended_at'], 'pomodoro_sessions_focus_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pomodoro_sessions');
    }
};
