<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\NotificationAdminController;
use App\Http\Controllers\PoolController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\ForumCommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\PushTestController;
use App\Http\Controllers\MeController;

/*
|--------------------------------------------------------------------------
| API Routes – Moja Zgrada
|--------------------------------------------------------------------------
|
| Овде се дефинирани сите REST API рути за апликацијата "Moja Zgrada".
| Вклучува: Auth, Issues, Payments, Pools (Voting), Forum, Notifications, Dashboard.
|
*/

/*────────────────────────────────────────
| 🔹 Public Routes
|────────────────────────────────────────*/

Route::get('/ping', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'API connection works ✅',
    ]);
});

/*  
|--------------------------------------------------------------------------
| 📌 Push Test (Public) — ОСТАВЕНО ПУБЛИЧНО ЗА ТЕСТИРАЊЕ
|-------------------------------------------------------------------------- 
|
| ВАЖНО:
| Оваа рута моментално е public за полесно тестирање со Postman.
| Кога ќе биде готово, ќе ја ставиме под auth:sanctum.
|
*/

Route::post('/push/test', [PushTestController::class, 'sendTest']);


/*────────────────────────────────────────
| 🔐 Auth Routes
|────────────────────────────────────────*/

Route::prefix('auth')->group(function () {

    Route::post('/register', [AuthController::class, 'register']);
    // 🛡️ Login route со brute-force заштита
    Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');


    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

});


/*────────────────────────────────────────
| 🔐 Protected Routes (auth:sanctum)
|────────────────────────────────────────*/

Route::middleware('auth:sanctum')->group(function () {

    /*────────────────────────────────────────
    | 🧾 Issues
    |────────────────────────────────────────*/
    Route::prefix('issues')->group(function () {
        Route::get('/', [IssueController::class, 'index']);
        Route::get('/{id}', [IssueController::class, 'show']);
        Route::post('/', [IssueController::class, 'store']);
        Route::post('/{id}/comments', [IssueController::class, 'addComment']);
        Route::post('/{id}/media', [IssueController::class, 'addMedia']);
        Route::patch('/{id}/status', [IssueController::class, 'changeStatus']);
    });


    /*────────────────────────────────────────
    | 🗳️ Voting / Pools
    |────────────────────────────────────────*/
    Route::prefix('pools')->group(function () {
        Route::get('/', [PoolController::class, 'index']);
        Route::get('/{pool}', [PoolController::class, 'show']);
        Route::post('/{pool}/vote', [PoolController::class, 'vote']);

        // само за администратори
        Route::post('/', [PoolController::class, 'store']);
        Route::post('/{id}/close', [PoolController::class, 'close']);
    });


    /*────────────────────────────────────────
    | 💳 Payments
    |────────────────────────────────────────*/
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::get('/{payment}', [PaymentController::class, 'show']);
        Route::post('/{payment}/pay', [PaymentController::class, 'pay']);
    });

    Route::get('/payments/{id}/download-invoice', [PaymentController::class, 'downloadInvoice']);


    /*────────────────────────────────────────
    | 💬 Forum (Posts + Comments)
    |────────────────────────────────────────*/
    Route::prefix('forum')->group(function () {

        // Новите posts рути
        Route::prefix('posts')->group(function () {
            Route::get('/', [ForumController::class, 'index']);
            Route::post('/', [ForumController::class, 'store']);
            Route::get('/{post}', [ForumController::class, 'show']);
            Route::put('/{post}', [ForumController::class, 'update']);
            Route::delete('/{post}', [ForumController::class, 'destroy']);

            // Коментари
            Route::get('/{post}/comments', [ForumCommentController::class, 'index']);
            Route::post('/{post}/comments', [ForumCommentController::class, 'store']);
        });

        // Стар alias
        Route::get('/', [ForumController::class, 'index']);
        Route::post('/', [ForumController::class, 'store']);
        Route::get('/{post}', [ForumController::class, 'show']);
        Route::put('/{post}', [ForumController::class, 'update']);
        Route::delete('/{post}', [ForumController::class, 'destroy']);
    });

    Route::delete('/forum/comments/{comment}', [ForumCommentController::class, 'destroy']);



    /*────────────────────────────────────────
    | 🔔 Notifications (User Scope)
    |────────────────────────────────────────*/
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/mark-all', [NotificationController::class, 'markAll']);
        Route::post('/mark-one', [NotificationController::class, 'markOne']);
    });


    /*────────────────────────────────────────
    | 🧑‍💼 Admin Notifications
    |────────────────────────────────────────*/
    Route::prefix('admin')->group(function () {
        Route::post('/notifications', [NotificationAdminController::class, 'store']);
        Route::post('/notifications/{id}/send', [NotificationAdminController::class, 'send']);
    });


    /*────────────────────────────────────────
    | 📊 Dashboard
    |────────────────────────────────────────*/
    Route::get('/dashboard', [DashboardController::class, 'index']);


    /*────────────────────────────────────────
    | 📲 Push Notification – Device Register
    |────────────────────────────────────────*/
    Route::post('/device/register', [DeviceTokenController::class, 'store']);

    /*────────────────────────────────────────
    |  EditProfileScreen 
    |────────────────────────────────────────*/
    Route::post('/me/update', [\App\Http\Controllers\MeController::class, 'update']);


    /*  
    |--------------------------------------------------------------------------
    | 📌 Push Test (AUTH) — Ќе го вклучиме подоцна
    |--------------------------------------------------------------------------
    
    Route::post('/push/test', [PushTestController::class, 'sendTest']);
    */
});

