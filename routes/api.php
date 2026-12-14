<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTE  (tanpa token)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Protected: butuh token. Alamat akhir: /api/auth/me dan /api/auth/logout
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Melihat buku boleh siapa saja
Route::apiResource('books', BookController::class)->only(['index', 'show']);

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTE  (wajib token JWT: auth:api)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    // Semua pengguna yang sudah login (user dan admin)
    // Analisis: meminjam/mengembalikan buku adalah aktivitas harian anggota perpustakaan.
    Route::post('/members/{member}/borrow-book', [MemberController::class, 'borrowBook']);
    Route::patch('/members/{member}/return-book/{book}', [MemberController::class, 'returnBook']);

    // Khusus admin (role:admin harus SETELAH auth:api)
    Route::middleware('role:admin')->group(function () {
        // Mengubah data buku (store, update, destroy)
        Route::apiResource('books', BookController::class)->except(['index', 'show']);

        // Mengelola data member (data pengguna perpustakaan)
        Route::apiResource('members', MemberController::class);
    });
});
