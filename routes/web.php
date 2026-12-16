<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RoleAccessController;
use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'permission'])->group(function (): void {
    Route::get('/', HomeController::class)->name('view.Home.php');

    Route::get('/users', [UserController::class, 'index'])->name('list.users');
    Route::get('/users/create', [UserController::class, 'create'])->name('add.users');
    Route::post('/users', [UserController::class, 'store'])->name('create.users');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('edit.users');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('update.users');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('delete.users');

    Route::get('/access/users', [UserAccessController::class, 'index'])->name('list.UserAccess.php');
    Route::get('/access/users/{user}', [UserAccessController::class, 'edit'])->name('edit.UserAccess.php');
    Route::put('/access/users/{user}', [UserAccessController::class, 'update'])->name('update.UserAccess.php');
    Route::post('/access/users/{user}/apply-role', [UserAccessController::class, 'applyRole'])->name('apply.UserAccess.php');

    Route::get('/access/roles', [RoleAccessController::class, 'index'])->name('list.RoleAccess.php');
    Route::post('/access/roles', [RoleAccessController::class, 'store'])->name('add.RoleAccess.php');
    Route::get('/access/roles/{role}', [RoleAccessController::class, 'edit'])->name('edit.RoleAccess.php');
    Route::put('/access/roles/{role}', [RoleAccessController::class, 'update'])->name('update.RoleAccess.php');
    Route::delete('/access/roles/{role}', [RoleAccessController::class, 'destroy'])->name('delete.RoleAccess.php');
    Route::put('/access/roles/{role}/access', [RoleAccessController::class, 'saveAccess'])->name('apply.RoleAccess.php');
});
