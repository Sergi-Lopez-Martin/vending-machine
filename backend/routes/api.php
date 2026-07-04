<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VendingMachine\Infrastructure\Http\Controller\GetMachineStateController;
use VendingMachine\Infrastructure\Http\Controller\InsertCoinController;
use VendingMachine\Infrastructure\Http\Controller\PurchaseProductController;
use VendingMachine\Infrastructure\Http\Controller\ReturnCoinsController;
use VendingMachine\Infrastructure\Http\Controller\ServiceMachineController;

Route::get('/machine', GetMachineStateController::class);
Route::post('/machine/coins', InsertCoinController::class);
Route::post('/machine/coins/return', ReturnCoinsController::class);
Route::post('/machine/purchase', PurchaseProductController::class);
Route::put('/machine/service', ServiceMachineController::class);
