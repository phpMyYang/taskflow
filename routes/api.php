<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\NewPasswordController;
use App\Http\Controllers\ActivityLogController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES (Walang Auth na kailangan)
|--------------------------------------------------------------------------
*/

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Password Reset & Verification
Route::post('/forgot-password', [NewPasswordController::class, 'forgotPassword']);
Route::post('/reset-password', [NewPasswordController::class, 'reset']);
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');
Route::post('/email/resend', [VerificationController::class, 'resend']);

// --- IMPORTANTE: DITO DAPAT NAKALAGAY ANG JOIN ROUTE (SA LABAS NG AUTH) ---
Route::get('/projects/{project_id}/join/{user_id}', [ProjectController::class, 'join'])->name('project.join');


/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES (Kailangan ng Token)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/profile/update', [ProfileController::class, 'update']); // POST kasi multipart/form-data
    Route::post('/profile/password', [ProfileController::class, 'changePassword']);
    Route::get('/profile/stats', [ProfileController::class, 'stats']);
    Route::post('/profile/delete', [ProfileController::class, 'destroy']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Projects
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{id}', [ProjectController::class, 'show']);
    Route::put('/projects/{id}', [ProjectController::class, 'update']);
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);
    
    // Project Invites & Members (Ito need ng auth kasi owner ang gagawa)
    Route::post('/projects/{id}/invite', [ProjectController::class, 'invite']);
    Route::delete('/projects/{projectId}/members/{userId}', [ProjectController::class, 'removeMember']);
    Route::post('/projects/{id}/leave', [ProjectController::class, 'leave']);

    // Tasks
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::put('/tasks/{id}', [TaskController::class, 'update']);
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);
    Route::put('/tasks/{id}/move', [TaskController::class, 'move']);

    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
});