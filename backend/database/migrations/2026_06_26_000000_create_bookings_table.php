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
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->uuid('coach_id');
            $table->uuid('coach_schedule_id');
            $table->uuid('membership_id');
            $table->date('booking_date');
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();

            // Status transition timestamps
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // Auditing snapshots
            $table->json('coach_snapshot')->nullable();
            $table->json('member_snapshot')->nullable();
            $table->json('membership_snapshot')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('member_id')
                ->references('id')
                ->on('members')
                ->onDelete('cascade');

            $table->foreign('coach_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('coach_schedule_id')
                ->references('id')
                ->on('coach_schedules')
                ->onDelete('cascade');

            $table->foreign('membership_id')
                ->references('id')
                ->on('member_packages')
                ->onDelete('cascade');

            // Indexes
            $table->index('member_id');
            $table->index('coach_id');
            $table->index('coach_schedule_id');
            $table->index('membership_id');
            $table->index('status');
            $table->index('booking_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
