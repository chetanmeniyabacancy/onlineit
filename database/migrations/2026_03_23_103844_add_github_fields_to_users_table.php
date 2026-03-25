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
        Schema::table('users', function (Blueprint $table) {
            $table->string('github_id')->nullable()->unique()->after('id');
            $table->string('github_username')->nullable()->after('email');
            $table->text('github_token')->nullable()->after('github_username');
            $table->string('selected_repo_full_name')->nullable()->after('github_token');
            $table->string('selected_repo_branch')->nullable()->after('selected_repo_full_name');
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'github_id',
                'github_username',
                'github_token',
                'selected_repo_full_name',
                'selected_repo_branch',
            ]);

            $table->string('password')->nullable(false)->change();
        });
    }
};
