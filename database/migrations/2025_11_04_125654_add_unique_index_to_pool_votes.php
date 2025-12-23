<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('pool_votes', function (Blueprint $table) {
            // ⛔ гарантира 1 user = 1 глас по pool
            if (! $this->indexExists('pool_votes', 'pool_votes_unique_user_per_pool')) {
                $table->unique(['pool_id', 'user_id'], 'pool_votes_unique_user_per_pool');
            }

            // ⚡ помошен индекс за пребарување по pool + опција
            if (! $this->indexExists('pool_votes', 'pool_votes_pool_option_idx')) {
                $table->index(['pool_id', 'pool_option_id'], 'pool_votes_pool_option_idx');
            }
        });
    }

    public function down(): void {
        Schema::table('pool_votes', function (Blueprint $table) {
            $table->dropUnique('pool_votes_unique_user_per_pool');
            $table->dropIndex('pool_votes_pool_option_idx');
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $exists = $connection->select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$index]);
        return !empty($exists);
    }
};
