<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')
    ->prefix('auth')
    ->name('auth.')
    ->controller(AuthController::class)
    ->group(function () {
        Route::get('/me', 'me')->name('me');
        Route::post('/logout', 'logout')->name('logout');
    });

Route::middleware('auth:sanctum')
    ->prefix('tickets')
    ->name('tickets.')
    ->controller(TicketController::class)
    ->group(function () {
        Route::post('/index', 'index')->name('index'); 
        Route::get('/ticket/{code}', 'show')->name('show');
        Route::post('/ticket', 'store')->name('store');
        Route::post('/ticket-reply/{code}', 'storeReply')->name('storeReply');
    });

Route::middleware('auth:sanctum')
    ->prefix('dashboards')
    ->name('dashboard.')
    ->controller(DashboardController::class)
    ->group(function () {
        Route::get('/index', 'getStatistics')->name('index');
    });
 