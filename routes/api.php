<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});

Route::get('export/{locale}', ExportController::class)
    ->where('locale', '[a-z]{2}(-[A-Z]{2})?');

Route::middleware('auth:api')->group(function () {
    Route::get('languages', [TranslationController::class, 'languages']);
    Route::post('languages', [TranslationController::class, 'storeLanguage']);

    Route::get('tags', [TranslationController::class, 'tags']);
    Route::post('tags', [TranslationController::class, 'storeTag']);

    Route::get('translations', [TranslationController::class, 'index']);
    Route::post('translations', [TranslationController::class, 'store']);
    Route::get('translations/{id}', [TranslationController::class, 'show'])->whereNumber('id');
    Route::put('translations/{id}', [TranslationController::class, 'update'])->whereNumber('id');
    Route::delete('translations/{id}', [TranslationController::class, 'destroy'])->whereNumber('id');
});
