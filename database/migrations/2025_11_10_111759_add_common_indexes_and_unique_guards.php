<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Check if index already exists (MySQL-safe) */
    private function mysqlIndexExists(string $table, string $index): bool
    {
        $dbName = DB::getDatabaseName();
        $rows = DB::select("
            SELECT 1 FROM information_schema.statistics
            WHERE table_schema = ? AND table_name = ? AND index_name = ?
            LIMIT 1
        ", [$dbName, $table, $index]);
        return !empty($rows);
    }

    private function ensureIndex(string $table, string $column, string $indexName): void
    {
        if (!Schema::hasColumn($table, $column)) return;
        if ($this->mysqlIndexExists($table, $indexName)) return;
        DB::statement("CREATE INDEX `$indexName` ON `$table` (`$column`)");
    }

    private function ensureUnique(string $table, array $columns, string $indexName): void
    {
        foreach ($columns as $col) {
            if (!Schema::hasColumn($table, $col)) return;
        }
        if ($this->mysqlIndexExists($table, $indexName)) return;
        $cols = implode('`,`', $columns);
        DB::statement("CREATE UNIQUE INDEX `$indexName` ON `$table` (`$cols`)");
    }

    public function up(): void
    {
        // ── Issues
        $this->ensureIndex('issues', 'building_id', 'issues_building_id_index');
        $this->ensureIndex('issues', 'apartment_id', 'issues_apartment_id_index');
        $this->ensureIndex('issues', 'user_id', 'issues_user_id_index');

        // ── Issue media
        $this->ensureIndex('issue_media', 'issue_id', 'issue_media_issue_id_index');
        $this->ensureIndex('issue_media', 'user_id', 'issue_media_user_id_index');

        // ── Payments
        $this->ensureIndex('payments', 'user_id', 'payments_user_id_index');
        if (Schema::hasColumn('payments', 'building_id')) {
            $this->ensureIndex('payments', 'building_id', 'payments_building_id_index');
        }

        // ── Forum
        $this->ensureIndex('forum_posts', 'user_id', 'forum_posts_user_id_index');
        if (Schema::hasColumn('forum_posts', 'building_id')) {
            $this->ensureIndex('forum_posts', 'building_id', 'forum_posts_building_id_index');
        }
        $this->ensureIndex('forum_comments', 'post_id', 'forum_comments_post_id_index');
        $this->ensureIndex('forum_comments', 'user_id', 'forum_comments_user_id_index');

        // ── Pools
        if (Schema::hasColumn('pools', 'building_id')) {
            $this->ensureIndex('pools', 'building_id', 'pools_building_id_index');
        }
        $this->ensureIndex('pool_options', 'pool_id', 'pool_options_pool_id_index');
        $this->ensureIndex('pool_votes', 'pool_id', 'pool_votes_pool_id_index');
        $this->ensureIndex('pool_votes', 'user_id', 'pool_votes_user_id_index');
        $this->ensureUnique('pool_votes', ['pool_id','user_id'], 'pool_votes_pool_user_unique');

        // ── Notifications
        $this->ensureIndex('user_notifications', 'user_id', 'user_notifications_user_id_index');
        $this->ensureIndex('user_notifications', 'notification_id', 'user_notifications_notification_id_index');
    }

    public function down(): void
    {
        // optional: DROP INDEX ... ако сакаш, но може да остане празно
    }
};
