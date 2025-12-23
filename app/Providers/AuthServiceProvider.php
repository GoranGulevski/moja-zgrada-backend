<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

// Models
use App\Models\Issue;
use App\Models\Payment;
use App\Models\Notification;
use App\Models\ForumPost;
use App\Models\ForumComment;

// Policies
use App\Policies\IssuePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\ForumPostPolicy;
use App\Policies\ForumCommentPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Мапирање на моделите со нивните policies.
     */
    protected $policies = [
        Issue::class         => IssuePolicy::class,
        Payment::class       => PaymentPolicy::class,
        Notification::class  => NotificationPolicy::class,

        // ✅ Форум модул — користи точни policies
        ForumPost::class     => ForumPostPolicy::class,
        ForumComment::class  => ForumCommentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // ✅ Admin корисниците можат да прават сè
        Gate::before(function ($user, $ability) {
            return $user->role === 'admin' ? true : null;
        });
    }
}
