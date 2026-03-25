<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('builds') && Schema::hasTable('projects')) {
            Schema::table('builds', function (Blueprint $table) {
                // Avoid duplicate constraint errors on repeated runs.
                $table->foreign('project_id', 'builds_project_id_foreign')
                    ->references('id')
                    ->on('projects')
                    ->onDelete('cascade');

                if (Schema::hasColumn('builds', 'triggered_by')) {
                    $table->foreign('triggered_by', 'builds_triggered_by_foreign')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('project_user') && Schema::hasTable('projects')) {
            Schema::table('project_user', function (Blueprint $table) {
                $table->foreign('project_id', 'project_user_project_id_foreign')
                    ->references('id')
                    ->on('projects')
                    ->onDelete('cascade');

                $table->foreign('user_id', 'project_user_user_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade');

                if (Schema::hasColumn('project_user', 'granted_by')) {
                    $table->foreign('granted_by', 'project_user_granted_by_foreign')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('builds')) {
            Schema::table('builds', function (Blueprint $table) {
                $table->dropForeign('builds_project_id_foreign');
                $table->dropForeign('builds_triggered_by_foreign');
            });
        }

        if (Schema::hasTable('project_user')) {
            Schema::table('project_user', function (Blueprint $table) {
                $table->dropForeign('project_user_project_id_foreign');
                $table->dropForeign('project_user_user_id_foreign');
                $table->dropForeign('project_user_granted_by_foreign');
            });
        }
    }
};

