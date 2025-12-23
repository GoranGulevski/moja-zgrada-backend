<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ user_notifications — pivot меѓу users и notifications
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->index(['user_id', 'notification_id'], 'user_notifications_user_notification_idx');
        });

        // ✅ issues
        Schema::table('issues', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'issues_user_status_idx');
            $table->index('created_at', 'issues_created_at_idx');
        });

        // ✅ payments
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'payments_user_status_idx');
            $table->index('created_at', 'payments_created_at_idx');
        });

        // ✅ pool_votes
        Schema::table('pool_votes', function (Blueprint $table) {
            $table->index(['user_id', 'pool_option_id'], 'pool_votes_user_option_idx');
        });

        // ✅ forum_posts
        Schema::table('forum_posts', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'forum_posts_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('user_notifications', fn(Blueprint $t) => $t->dropIndex('user_notifications_user_notification_idx'));
        Schema::table('issues', fn(Blueprint $t) => $t->dropIndex(['issues_user_status_idx', 'issues_created_at_idx']));
        Schema::table('payments', fn(Blueprint $t) => $t->dropIndex(['payments_user_status_idx', 'payments_created_at_idx']));
        Schema::table('pool_votes', fn(Blueprint $t) => $t->dropIndex('pool_votes_user_option_idx'));
        Schema::table('forum_posts', fn(Blueprint $t) => $t->dropIndex('forum_posts_user_created_idx'));
    }
};
