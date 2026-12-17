<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('priority', 10)->default('medium');   // low | medium | high
            $table->string('status', 20)->default('pending');    // pending | in_progress | completed
            $table->date('deadline')->nullable();
            $table->unsignedSmallInteger('estimated_pomodoros')->nullable();
            // Set automatically when status becomes "completed". Needed so that
            // daily stats, heatmap details and goals can date a completion
            // without relying on updated_at (which changes on every edit).
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'deadline']);
            $table->index(['user_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
