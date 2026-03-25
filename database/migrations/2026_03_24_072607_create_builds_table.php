<?php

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
        Schema::create('builds', function (Blueprint $table) {
            $table->id();
            // NOTE: Foreign keys are added in a later migration to avoid ordering issues
            // when multiple migrations share the same timestamp.
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('triggered_by')->nullable();
            $table->index('project_id');
            $table->index('triggered_by');
            $table->string('environment');
            $table->string('status')->default('queued');
            $table->unsignedBigInteger('jenkins_build_number')->nullable();
            $table->string('jenkins_job')->nullable();
            $table->string('jenkins_url')->nullable();
            $table->longText('console_output')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('builds');
    }
};
