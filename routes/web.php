<?php

use Illuminate\Support\Facades\Route;
use Opcoes\Http\Controllers\AnalysisController;
use Opcoes\Http\Controllers\AuthController;
use Opcoes\Http\Controllers\DashboardController;
use Opcoes\Http\Controllers\MarketController;
use Opcoes\Http\Controllers\ProfileController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/mercados', [MarketController::class, 'index'])->name('markets');
    Route::get('/analise', [AnalysisController::class, 'index'])->name('analysis');
});
