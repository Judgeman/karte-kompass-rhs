<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ReleaseNotesController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureInstalled;
use Illuminate\Support\Facades\Route;

Route::middleware(['guest', EnsureInstalled::class])->group(function () {
    Route::get('/einrichtung', [SetupController::class, 'show'])->name('setup');
    Route::post('/einrichtung', [SetupController::class, 'store'])->middleware('throttle:10,1');

    Route::view('/', 'welcome')->name('welcome');
    Route::get('/anmelden', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/anmelden', [AuthController::class, 'login'])->middleware('throttle:60,1');
    Route::get('/passwort-vergessen', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/passwort-vergessen', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/passwort-neu/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/passwort-neu', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/registrieren', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registrieren', [AuthController::class, 'register'])->middleware('throttle:60,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/abmelden', [AuthController::class, 'logout'])->name('logout');

    Route::get('/release-notes', ReleaseNotesController::class)->name('release-notes');

    Route::view('/karte', 'practice')->name('practice');

    Route::get('/kategorien', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/kategorien/{category}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/aufgaben/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::post('/aufgaben/{task}', [TaskController::class, 'answer'])->middleware('throttle:30,1')->name('tasks.answer');
    Route::post('/aufgaben/{task}/hilfe', [TaskController::class, 'hint'])->name('tasks.hint');

    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('/email', [Admin\MailSettingsController::class, 'edit'])->name('mail.edit');
        Route::put('/email', [Admin\MailSettingsController::class, 'update'])->name('mail.update');
        Route::delete('/email', [Admin\MailSettingsController::class, 'destroy'])->name('mail.destroy');
        Route::post('/email/test', [Admin\MailSettingsController::class, 'test'])->middleware('throttle:10,1')->name('mail.test');

        Route::get('/aktualisieren', [Admin\UpdateController::class, 'show'])->name('update.show');
        Route::post('/aktualisieren', [Admin\UpdateController::class, 'run'])->name('update.run');

        Route::get('/import-export', [Admin\TransferController::class, 'show'])->name('transfer.show');
        Route::post('/import-export', [Admin\TransferController::class, 'import'])->name('transfer.import');
        Route::get('/import-export/alle', [Admin\TransferController::class, 'exportAll'])->name('transfer.export-all');
        Route::get('/import-export/{category}', [Admin\TransferController::class, 'export'])->name('transfer.export');

        Route::get('/benutzer', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/benutzer/{user}/freigabe', [Admin\UserController::class, 'approve'])->name('users.approve');
        Route::delete('/benutzer/{user}', [Admin\UserController::class, 'reject'])->name('users.reject');
        Route::get('/benutzer/{user}/zuruecksetzen', [Admin\UserController::class, 'confirmReset'])->name('users.confirm-reset');
        Route::delete('/benutzer/{user}/fortschritt', [Admin\UserController::class, 'reset'])->name('users.reset');
        Route::post('/codes', [Admin\UserController::class, 'storeInvitations'])->name('invitations.store');
        Route::delete('/codes/{invitation}', [Admin\UserController::class, 'destroyInvitation'])->name('invitations.destroy');

        Route::resource('kategorien', Admin\CategoryController::class)
            ->parameters(['kategorien' => 'category'])->names('categories')->except(['index', 'show']);
        Route::resource('aufgaben', Admin\TaskController::class)
            ->parameters(['aufgaben' => 'task'])->names('tasks')->except(['index', 'show']);
    });
});
