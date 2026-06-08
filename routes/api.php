<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DisputeController;
use App\Http\Controllers\Api\V1\KycController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('profile', [ProfileController::class, 'show']);
        Route::match(['put', 'patch'], 'profile', [ProfileController::class, 'update']);
        Route::get('kyc', [KycController::class, 'show']);
        Route::post('kyc', [KycController::class, 'store']);

        Route::get('transactions', [TransactionController::class, 'index']);
        Route::post('transactions', [TransactionController::class, 'store']);
        Route::match(['put', 'patch'], 'transactions/{transaction:reference}', [TransactionController::class, 'update']);
    });

    Route::get('transactions/{transaction:reference}', [TransactionController::class, 'show']);
    Route::post('transactions/{transaction:reference}/accept', [TransactionController::class, 'accept']);
    Route::post('transactions/{transaction:reference}/payments', [PaymentController::class, 'initiate']);
    Route::post('payments/webhook', [PaymentController::class, 'webhook']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('transactions/{transaction:reference}/disputes', [DisputeController::class, 'store']);
        Route::get('disputes/{dispute:reference}', [DisputeController::class, 'show']);
        Route::post('disputes/{dispute:reference}/messages', [DisputeController::class, 'addMessage']);
        Route::post('disputes/{dispute:reference}/evidence', [DisputeController::class, 'addEvidence']);
        Route::post('disputes/{dispute:reference}/resolve', [DisputeController::class, 'resolve']);
    });
});
