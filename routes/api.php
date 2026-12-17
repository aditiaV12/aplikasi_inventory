<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\PartnerController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockTransactionController;
use App\Http\Controllers\Api\StockTransactionItemController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // Master Data (baca boleh semua user login; kelola user/master bisa dibatasi middleware role:admin)
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('partners', PartnerController::class);
    Route::apiResource('users', UserController::class);

    // Transaksi Stok
    Route::apiResource('stock-transactions', StockTransactionController::class);
    Route::post('stock-transactions/{stock_transaction}/post', [StockTransactionController::class, 'post']);
    Route::post('stock-transactions/{stock_transaction}/cancel', [StockTransactionController::class, 'cancel']);
    Route::post('stock-transactions/{stock_transaction}/reverse', [StockTransactionController::class, 'reverse']);

    // Nested CRUD untuk item dalam draft transaksi
    Route::apiResource('stock-transactions.items', StockTransactionItemController::class)
        ->only(['index', 'store', 'update', 'destroy']);
});
