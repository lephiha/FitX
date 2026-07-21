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
        Schema::create('package_pauses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_package_id');
            $table->date('paused_from');
            $table->date('paused_to')->nullable();
            $table->string('status', 20)->default('active'); // active, ended
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys & Indexes
            $table->foreign('member_package_id')
                ->references('id')
                ->on('member_packages')
                ->onDelete('cascade');

            $table->index('member_package_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_pauses');
    }
};
