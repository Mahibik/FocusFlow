<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timer_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('focus_duration')->default(25);          // minutes
            $table->unsignedSmallInteger('short_break_duration')->default(5);     // minutes
            $table->unsignedSmallInteger('long_break_duration')->default(15);     // minutes
            $table->unsignedSmallInteger('long_break_interval')->default(4);      // focus sessions
            $table->boolean('auto_start_break')->default(false);
            $table->boolean('auto_start_focus')->default(false);
            $table->boolean('sound_enabled')->default(true);
            // Target behind the "daily focus goal" progress on Dashboard/Pomodoro.
            $table->unsignedSmallInteger('daily_focus_goal_minutes')->default(120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timer_settings');
    }
};
