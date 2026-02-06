<?php

use App\Http\Controllers\Api\ProjectController as ApiProjectController;
use App\Http\Controllers\Api\TaskController as ApiTaskController;
use App\Http\Controllers\Api\CommentController as ApiCommentController;
use App\Http\Controllers\Api\DashboardController as ApiDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // Dashboard
    Route::get('/dashboard', [ApiDashboardController::class, 'index']);

    // Projects
    Route::apiResource('projects', ApiProjectController::class);

    // Tasks
    Route::apiResource('tasks', ApiTaskController::class);
    
    // Comments
    Route::post('tasks/{task}/comments', [ApiCommentController::class, 'store']);
    Route::put('comments/{comment}', [ApiCommentController::class, 'update']);
    Route::delete('comments/{comment}', [ApiCommentController::class, 'destroy']);
});
