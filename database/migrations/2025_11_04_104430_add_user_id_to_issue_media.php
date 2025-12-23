<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('issue_media', function (Blueprint $table) {
            if (!Schema::hasColumn('issue_media', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('issue_id')->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('issue_media', function (Blueprint $table) {
            if (Schema::hasColumn('issue_media', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
        });
    }
};
