<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\RequestController;
use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DeadLetterJobController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;

// ── Public ────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login',    [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
});

// ── Protected ─────────────────────────────────────────────────────────
Route::middleware('auth:api')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::get('me',      [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh',[AuthController::class, 'refresh']);
    });

    // Workflows (admin only)
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('workflows', WorkflowController::class);
        Route::apiResource('users',     UserController::class)->except(['update']);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus']);
        Route::apiResource('roles',     RoleController::class);
        Route::get('jobs',              [DeadLetterJobController::class, 'index']);
        Route::post('jobs/{job}/retry', [DeadLetterJobController::class, 'retry']);
        Route::post('jobs/{job}/resolve',[DeadLetterJobController::class,'resolve']);
        Route::delete('jobs/{job}',     [DeadLetterJobController::class, 'destroy']);
        Route::get('reports/summary',   [ReportController::class, 'summary']);
        Route::get('reports/audit-log', [ReportController::class, 'auditLog']);
        Route::get('reports/requests',  [ReportController::class, 'allRequests']);
    });

    // Requests (employee + admin)
    Route::middleware('role:admin|employee')->group(function () {
        Route::get('requests',      [RequestController::class, 'index']);
        Route::post('requests',     [RequestController::class, 'store']);
        Route::get('requests/{id}', [RequestController::class, 'show']);
    });

    // Approvals (approver + admin)
    Route::middleware('role:admin|approver')->group(function () {
        Route::get('approvals/pending',  [ApprovalController::class, 'pending']);
        Route::get('approvals/history',  [ApprovalController::class, 'history']);
        Route::post('approvals/{requestId}/steps/{stepInstanceId}', [ApprovalController::class, 'submitAction']);
    });

    // Shared: employees can read active workflows to submit requests
    Route::get('workflows', [WorkflowController::class, 'index']);
});
