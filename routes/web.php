<?php

use App\Http\Controllers\PenggunaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [PenggunaController::class, 'showLogin'])->name('login');
Route::post('/login', [PenggunaController::class, 'login'])->name('login.store');
Route::post('/logout', [PenggunaController::class, 'logout'])->name('logout');
Route::get('/dashboard', [PenggunaController::class, 'dashboard'])->name('dashboard');
Route::get('/users', [PenggunaController::class, 'users'])->name('users.index');
Route::get('/products', [PenggunaController::class, 'products'])->name('products.index');
Route::get('/register', [PenggunaController::class, 'showRegister'])->name('register');
Route::post('/register', [PenggunaController::class, 'register'])->name('register.store');
