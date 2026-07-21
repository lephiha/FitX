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
        Schema::create('coach_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('coach_profile_id');
            $table->date('schedule_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            // Foreign Key constraint
            $table->foreign('coach_profile_id')
                ->references('id')
                ->on('coach_profiles')
                ->onDelete('cascade');

            // Unique constraint to prevent duplicate identical slots for the same coach
            $table->unique(['coach_profile_id', 'schedule_date', 'start_time', 'end_time'], 'coach_schedule_slots_unique');

            // Indexes for speed optimization
            $table->index('schedule_date');
            $table->index('coach_profile_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coach_schedules');
    }
};
