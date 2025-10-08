<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\Issue;
use App\Policies\IssuePolicy;
use App\Models\ForumPost;
use App\Policies\ForumPostPolicy;
use App\Models\ForumComment;
use App\Policies\ForumCommentPolicy;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Issue::class        => IssuePolicy::class,
        ForumPost::class    => ForumPostPolicy::class,
        ForumComment::class => ForumCommentPolicy::class,
    ];

    public function boot(): void
    {
        //
    }
}
