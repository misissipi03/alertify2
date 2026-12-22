<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Needed by Laravel's password reset.
        Schema::table('accounts', function (Blueprint $table) {
            $table->rememberToken();
        });

        // Null for anonymous reports and those filed before this migration.
        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->index('created_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropRememberToken();
        });
    }
};
