<?php

use App\Modules\ActivityLogs\Controllers\ActivityLogController;
use App\Modules\Authentication\Controllers\AuthController;
use App\Modules\Categories\Controllers\CategoryController;
use App\Modules\Finance\Controllers\FinanceController;
use App\Modules\Housing\Controllers\HousingController;
use App\Modules\Members\Controllers\MemberController;
use App\Modules\Purchases\Controllers\PurchaseController;
use App\Modules\Purchases\Controllers\PurchaseItemController;
use App\Modules\Purchases\Controllers\PurchaseItemParticipantController;
use App\Modules\Purchases\Controllers\PurchasePaymentController;
use App\Modules\Reports\Controllers\ReportController;
use App\Modules\Settlements\Controllers\SettlementController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::put('change-password', [AuthController::class, 'changePassword']);
        });
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('housing', [HousingController::class, 'show']);
        Route::get('housing/members', [MemberController::class, 'index']);
        Route::get('housing/settings', [HousingController::class, 'settings']);

        Route::get('members', [MemberController::class, 'index']);
        Route::post('members', [MemberController::class, 'store']);
        Route::get('members/{member}', [MemberController::class, 'show']);
        Route::put('members/{member}', [MemberController::class, 'update']);
        Route::patch('members/{member}/status', [MemberController::class, 'updateStatus']);
        Route::get('members/{member}/financial-profile', [MemberController::class, 'financialProfile']);
        Route::get('members/{member}/transactions', [MemberController::class, 'transactions']);
        Route::get('members/{member}/debts', [MemberController::class, 'debts']);

        Route::get('finance/overview', [FinanceController::class, 'overview']);
        Route::get('finance/balances', [FinanceController::class, 'balances']);
        Route::get('finance/member-balances', [FinanceController::class, 'memberBalances']);
        Route::get('finance/debts', [FinanceController::class, 'debts']);

        Route::prefix('reports')->group(function () {
            Route::get('overview', [ReportController::class, 'overview']);
            Route::get('expenses', [ReportController::class, 'expenses']);
            Route::get('categories', [ReportController::class, 'categories']);
            Route::get('members', [ReportController::class, 'members']);
            Route::get('daily', [ReportController::class, 'daily']);
            Route::get('weekly', [ReportController::class, 'weekly']);
            Route::get('monthly', [ReportController::class, 'monthly']);
        });

        Route::get('settlements', [SettlementController::class, 'index']);
        Route::post('settlements', [SettlementController::class, 'store']);
        Route::get('settlements/{settlement}', [SettlementController::class, 'show']);
        Route::post('settlements/{settlement}/confirm', [SettlementController::class, 'confirm']);
        Route::post('settlements/{settlement}/cancel', [SettlementController::class, 'cancel']);

        Route::get('categories', [CategoryController::class, 'index']);
        Route::post('categories', [CategoryController::class, 'store']);
        Route::get('categories/{category}', [CategoryController::class, 'show']);
        Route::put('categories/{category}', [CategoryController::class, 'update']);
        Route::patch('categories/{category}/status', [CategoryController::class, 'updateStatus']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

        Route::get('activity-logs', [ActivityLogController::class, 'index']);
        Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show']);

        Route::get('purchases', [PurchaseController::class, 'index']);
        Route::post('purchases', [PurchaseController::class, 'store']);
        Route::get('purchases/{purchase}', [PurchaseController::class, 'show']);
        Route::put('purchases/{purchase}', [PurchaseController::class, 'update']);
        Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy']);
        Route::post('purchases/{purchase}/confirm', [PurchaseController::class, 'confirm']);
        Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel']);

        Route::scopeBindings()->group(function () {
            Route::post('purchases/{purchase}/items', [PurchaseItemController::class, 'store']);
            Route::put('purchases/{purchase}/items/{item}', [PurchaseItemController::class, 'update']);
            Route::delete('purchases/{purchase}/items/{item}', [PurchaseItemController::class, 'destroy']);

            Route::get('purchases/{purchase}/payments', [PurchasePaymentController::class, 'index']);
            Route::post('purchases/{purchase}/payments', [PurchasePaymentController::class, 'store']);
            Route::put('purchases/{purchase}/payments/{payment}', [PurchasePaymentController::class, 'update']);
            Route::delete('purchases/{purchase}/payments/{payment}', [PurchasePaymentController::class, 'destroy']);

            Route::get('purchase-items/{item}/participants', [PurchaseItemParticipantController::class, 'index']);
            Route::post('purchase-items/{item}/participants', [PurchaseItemParticipantController::class, 'store']);
            Route::put('purchase-items/{item}/participants/{participant}', [PurchaseItemParticipantController::class, 'update']);
            Route::delete('purchase-items/{item}/participants/{participant}', [PurchaseItemParticipantController::class, 'destroy']);
        });
    });
});
