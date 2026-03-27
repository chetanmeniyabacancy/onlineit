<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('builds', function (Blueprint $table) {
            $table->string('provider')->default('jenkins')->after('environment');
            $table->string('external_deployment_id')->nullable()->after('jenkins_build_number');
            $table->string('external_project')->nullable()->after('external_deployment_id');
        });
    }

    public function down(): void
    {
        Schema::table('builds', function (Blueprint $table) {
            $table->dropColumn(['provider', 'external_deployment_id', 'external_project']);
        });
    }
};
