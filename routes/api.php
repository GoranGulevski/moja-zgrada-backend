<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PoolController; 
use App\Http\Controllers\ForumController;
use App\Http\Controllers\ForumCommentController;
use Illuminate\Http\Request;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ✅ Auth routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// ✅ Issues (Problems)
Route::middleware('auth:sanctum')->prefix('issues')->group(function () {
    Route::get('/', [IssueController::class, 'index']);
    Route::post('/', [IssueController::class, 'store']);
    Route::get('/{id}', [IssueController::class, 'show']);
    Route::post('/{id}/comment', [IssueController::class, 'comment']);
    Route::post('/{id}/media', [IssueController::class, 'uploadMedia']);
});

// ✅ Voting (Pools)
Route::middleware('auth:sanctum')->prefix('pools')->group(function () {
    Route::get('/', [PoolController::class, 'index']);          // сите гласања
    Route::post('/', [PoolController::class, 'store']);         // ново гласање (само админ)
    Route::get('/{id}', [PoolController::class, 'show']);       // детали за гласање
    Route::post('/{id}/vote', [PoolController::class, 'vote']); // гласај
    Route::post('/{id}/close', [PoolController::class, 'close']); // затвори (само админ)
});

// ✅ Payments
Route::middleware('auth:sanctum')->prefix('payments')->group(function () {
    Route::get('/', [PaymentController::class, 'index']);
    Route::get('/{id}', [PaymentController::class, 'show']);
    Route::post('/{id}/pay', [PaymentController::class, 'pay']);
    Route::get('/{id}/invoice', [PaymentController::class, 'downloadInvoice']);
});

// ✅ Notifications
Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead']);
});

// ✅ Forum (Posts + Comments)
Route::middleware('auth:sanctum')->prefix('forum')->group(function () {
    // 📌 Forum Posts
    Route::get('/', [ForumController::class, 'index']);          // сите постови
    Route::post('/', [ForumController::class, 'store']);         // нов пост
    Route::get('/{id}', [ForumController::class, 'show']);       // детали за пост
    Route::put('/{id}', [ForumController::class, 'update']);     // уреди пост
    Route::delete('/{id}', [ForumController::class, 'destroy']); // избриши пост
    Route::post('/{id}/lock', [ForumController::class, 'lock']); // заклучи пост (само админ)

    // 📌 Comments
    Route::get('/{postId}/comments', [ForumCommentController::class, 'index']);   // сите коментари на пост
    Route::post('/{postId}/comments', [ForumCommentController::class, 'store']);  // нов коментар
    Route::put('/comments/{commentId}', [ForumCommentController::class, 'update']);   // уреди коментар
    Route::delete('/comments/{commentId}', [ForumCommentController::class, 'destroy']); // избриши коментар
});

Route::get('/ping', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'API connection works ✅'
    ]);
});