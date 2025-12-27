<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\CustomerController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // ✅ 3.4 - đúng yêu cầu đề
    Route::middleware('auth:api')->get('/me', function (Request $request) {
        return response()->json([
            'ok' => true,
            'customer' => $request->user('api'),
        ]);
    });
});

/* =========================
   PART 4: PRODUCTS (public + admin)
   ========================= */

// public
Route::get('/products', [ProductController::class, 'index']);         // 4.1
Route::get('/products/search', [ProductController::class, 'search']); // 4.6
Route::get('/products/{id}', [ProductController::class, 'show']);     // 4.2

// admin only
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::post('/products', [ProductController::class, 'store']);       // 4.3
    Route::put('/products/{id}', [ProductController::class, 'update']);  // 4.4
    Route::delete('/products/{id}', [ProductController::class, 'destroy']); // 4.5
});

/* =========================
   PART 3: CUSTOMERS
   ========================= */

// 3.1 admin list customers
Route::middleware(['auth:api', 'admin'])->get('/customers', [CustomerController::class, 'index']);

// 3.2, 3.3 admin or self (check inside controller)
Route::middleware('auth:api')->group(function () {
    Route::get('/customers/{id}', [CustomerController::class, 'show']);
    Route::put('/customers/{id}', [CustomerController::class, 'update']);
});

/* =========================
   PART 5: ORDERS
   ========================= */

// admin filter orders by status (5.6)
Route::middleware(['auth:api','admin'])->get('/orders', [OrderController::class, 'adminIndex']);

Route::middleware('auth:api')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);                 // 5.1
    Route::get('/orders/{id}', [OrderController::class, 'show']);              // 5.2
    Route::get('/customers/{id}/orders', [OrderController::class, 'byCustomer']); // 5.3
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']); // 5.4
    Route::post('/orders/{id}/pay', [OrderController::class, 'pay']);          // 5.5
});
