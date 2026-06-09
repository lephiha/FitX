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
        Schema::create('coach_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->string('employee_code', 50)->unique();
            $table->json('specialties')->nullable();
            $table->integer('experience_years')->default(0);
            $table->json('certifications')->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar_url')->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->string('status', 20)->default('active'); // active, inactive
            $table->timestamps();

            // Foreign Key and Index optimizations
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->index('employee_code');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coach_profiles');
    }
};
