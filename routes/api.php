<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\VentasController;

Route::prefix('clientes')->group(function () {
    Route::get('/', [ClientsController::class, 'index']);
    Route::post('/', [ClientsController::class, 'store']);
    Route::get('/{client}', [ClientsController::class, 'show']);
    Route::put('/{client}', [ClientsController::class, 'update']);
    Route::delete('/{client}', [ClientsController::class, 'destroy']);
});

Route::prefix('ventas')->group(function () {
    Route::get('/', [VentasController::class, 'index']);
    Route::post('/', [VentasController::class, 'store']);
    Route::get('/{id}', [VentasController::class, 'show']);
    Route::put('/{id}', [VentasController::class, 'update']);
    Route::delete('/{id}', [VentasController::class, 'destroy']);
});