<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;

// Public Routes (Hindi kailangan ng Token)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes (Kailangan ng Valid Token)
Route::middleware('auth:sanctum')->group(function () {
    
    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Get User Profile (Test endpoint)
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // PROJECT ROUTES
    Route::get('/projects', [ProjectController::class, 'index']);       // List all my projects
    Route::post('/projects', [ProjectController::class, 'store']);      // Create new project
    Route::get('/projects/{id}', [ProjectController::class, 'show']);   // View single project details
    Route::post('/projects/{id}/invite', [ProjectController::class, 'invite']); // Invite member by email

    // TASK ROUTES
    Route::post('/tasks', [TaskController::class, 'store']);       // Create Task
    Route::put('/tasks/{id}/move', [TaskController::class, 'move']); // Move Task (Drag & Drop)
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy']); // Delete Task
});