<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreatorStudioController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Autentikasi JWT (/api/auth/*)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    // Public auth routes
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Protected auth routes (wajib token JWT)
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

/*
|--------------------------------------------------------------------------
| 2. Public Routes (Dapat diakses tanpa autentikasi)
|--------------------------------------------------------------------------
*/
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

/*
|--------------------------------------------------------------------------
| 3. Protected Routes (Wajib autentikasi JWT melalui middleware auth:api)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    // Endpoint untuk semua pengguna yang sudah login (user & creator)
    Route::get('users', [UserCollectionController::class, 'listUsers']);
    Route::get('users/{user}/collection', [UserCollectionController::class, 'index']);
    Route::post('users/{user}/collection', [UserCollectionController::class, 'store']);
    Route::delete('users/{user}/collection/{media}', [UserCollectionController::class, 'destroy']);

    /*
    |--------------------------------------------------------------------------
    | 4. Creator Studio & Manajemen Konten (RBAC: Hanya role creator)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:creator')->group(function () {
        // Creator Studio: seluruh operasi CRUD konten + upload thumbnail khusus role creator
        Route::prefix('creator-studio')->name('creator-studio.')->group(function () {
            Route::apiResource('media', CreatorStudioController::class)
                ->parameters(['media' => 'media']);
            Route::post('media/{media}/thumbnail', [CreatorStudioController::class, 'uploadThumbnail'])
                ->name('media.thumbnail');
        });

        // Proteksi endpoint mutasi katalog media Modul 4 (hanya creator)
        Route::apiResource('media', MediaController::class)
            ->except(['index', 'show'])
            ->parameters(['media' => 'media']);
    });
});
