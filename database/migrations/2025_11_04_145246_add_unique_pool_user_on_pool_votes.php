<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pool_votes', function (Blueprint $table) {
            // ✅ спречи дупли гласови на база-слој
            if (! $this->indexExists('pool_votes', 'pool_votes_pool_user_unique')) {
                $table->unique(['pool_id', 'user_id'], 'pool_votes_pool_user_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pool_votes', function (Blueprint $table) {
            $table->dropUnique('pool_votes_pool_user_unique');
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $exists = \DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$index]);
        return !empty($exists);
    }
};
