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
        Schema::create('member_packages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('contract_number', 50)->unique();
            $table->uuid('member_id');
            $table->uuid('package_id');
            $table->uuid('coach_id')->nullable();
            $table->decimal('price_paid', 12, 2);
            $table->integer('remaining_sessions');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('pending');
            $table->string('payment_status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys & Indexes
            $table->foreign('member_id')
                ->references('id')
                ->on('members')
                ->onDelete('cascade');

            $table->foreign('package_id')
                ->references('id')
                ->on('membership_packages')
                ->onDelete('restrict');

            $table->foreign('coach_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null');

            $table->index('member_id');
            $table->index('package_id');
            $table->index('coach_id');
            $table->index('status');
            $table->index('contract_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_packages');
    }
};
