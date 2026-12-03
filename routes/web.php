<?php

use Illuminate\Support\Facades\Route;
use Opcoes\Http\Controllers\AnalysisController;
use Opcoes\Http\Controllers\AuthController;
use Opcoes\Http\Controllers\DashboardController;
use Opcoes\Http\Controllers\MarketController;
use Opcoes\Http\Controllers\ProfileController;
use Opcoes\Http\Controllers\ContractController;
use Opcoes\Http\Controllers\PositionController;
use Opcoes\Http\Controllers\TransactionController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // raiz
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // perfil
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/perfil', [ProfileController::class, 'update'])->name('profile.update');

    // aba mercados
    Route::get('/mercados', [MarketController::class, 'index'])->name('markets');

    // aba analise
    Route::get('/analise', [AnalysisController::class, 'index'])->name('analysis');

    // preview de black-scholes para contratos
    Route::get('/preview-bs', [ContractController::class, 'preview'])->name('contracts.preview');

    // contratos
    Route::get('/contratos', [ContractController::class, 'index'])->name('contracts');
    Route::get('/contratos/novo', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('/contratos', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('/contratos/{id}/editar', [ContractController::class, 'edit'])->whereNumber('id')->name('contracts.edit');
    Route::post('/contratos/{id}', [ContractController::class, 'update'])->whereNumber('id')->name('contracts.update');

    // posicoes
    Route::get('/posicoes', [PositionController::class, 'index'])->name('positions');
    Route::get('/posicoes/novo', [PositionController::class, 'create'])->name('positions.create');
    Route::post('/posicoes', [PositionController::class, 'store'])->name('positions.store');
    Route::get('/posicoes/{id}/fechar', [PositionController::class, 'closeForm'])->whereNumber('id')->name('positions.close.form');
    Route::post('/posicoes/{id}/fechar', [PositionController::class, 'close'])->whereNumber('id')->name('positions.close');

    // transacoes
    Route::get('/transacoes', [TransactionController::class, 'index'])->name('transactions');
    Route::get('/transacoes/novo', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transacoes', [TransactionController::class, 'store'])->name('transactions.store');
});
