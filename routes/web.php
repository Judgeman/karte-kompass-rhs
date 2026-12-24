<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'welcome')->name('welcome');
    Route::get('/anmelden', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/anmelden', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/registrieren', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registrieren', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/abmelden', [AuthController::class, 'logout'])->name('logout');

    Route::get('/kategorien', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/kategorien/{category}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/aufgaben/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::post('/aufgaben/{task}', [TaskController::class, 'answer'])->middleware('throttle:30,1')->name('tasks.answer');

    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('kategorien', Admin\CategoryController::class)
            ->parameters(['kategorien' => 'category'])->names('categories')->except(['index', 'show']);
        Route::resource('aufgaben', Admin\TaskController::class)
            ->parameters(['aufgaben' => 'task'])->names('tasks')->except(['index', 'show']);
    });
});
