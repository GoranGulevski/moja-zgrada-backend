<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ────────────────────────────────────────────────
        // ISSUES
        // ────────────────────────────────────────────────
        Schema::table('issues', function (Blueprint $table) {
            if (! $this->indexExists('issues', 'issues_user_id_index')) {
                $table->index('user_id');
            }
            if (! $this->indexExists('issues', 'issues_status_index')) {
                $table->index('status');
            }
            if (! $this->indexExists('issues', 'issues_priority_index')) {
                $table->index('priority');
            }
            if (! $this->indexExists('issues', 'issues_created_at_index')) {
                $table->index('created_at');
            }
        });

        // ────────────────────────────────────────────────
        // ISSUE_MEDIA
        // ────────────────────────────────────────────────
        Schema::table('issue_media', function (Blueprint $table) {
            if (! $this->indexExists('issue_media', 'issue_media_issue_id_index')) {
                $table->index('issue_id');
            }
            if (! $this->indexExists('issue_media', 'issue_media_user_id_index')) {
                $table->index('user_id');
            }
        });

        // ────────────────────────────────────────────────
        // PAYMENTS
        // ────────────────────────────────────────────────
        Schema::table('payments', function (Blueprint $table) {
            if (! $this->indexExists('payments', 'payments_user_id_index')) {
                $table->index('user_id');
            }
            if (! $this->indexExists('payments', 'payments_status_index')) {
                $table->index('status');
            }
            if (! $this->indexExists('payments', 'payments_created_at_index')) {
                $table->index('created_at');
            }
        });

        // ────────────────────────────────────────────────
        // APARTMENTS
        // ────────────────────────────────────────────────
        Schema::table('apartments', function (Blueprint $table) {
            if (! $this->indexExists('apartments', 'apartments_building_id_index')) {
                $table->index('building_id');
            }
        });

        // ────────────────────────────────────────────────
        // POOLS
        // ────────────────────────────────────────────────
        Schema::table('pools', function (Blueprint $table) {
            if (! $this->indexExists('pools', 'pools_status_index')) {
                $table->index('status');
            }
            if (! $this->indexExists('pools', 'pools_created_at_index')) {
                $table->index('created_at');
            }
        });
    }

    public function down(): void
    {
        // оставено празно - не мораш да ги drop-неш
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $schemaManager = $connection->getSchemaBuilder();
        $sm = $connection->select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$index]);
        return !empty($sm);
    }
};
