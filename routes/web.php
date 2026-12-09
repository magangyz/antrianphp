<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\SettingsController;
use App\Http\Middleware\EnsureAdminSession;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'display']);
Route::get('/display', [PageController::class, 'display']);
Route::get('/pasien', [PageController::class, 'patient']);
Route::get('/admin', [PageController::class, 'admin']);

Route::get('/api/state', [QueueController::class, 'state']);
Route::get('/api/settings', [SettingsController::class, 'show']);
Route::post('/api/ticket', [QueueController::class, 'createTicket']);
Route::post('/api/login', [AdminController::class, 'login']);

Route::middleware(EnsureAdminSession::class)->group(function (): void {
    Route::post('/api/logout', [AdminController::class, 'logout']);
    Route::post('/api/call-next', [QueueController::class, 'callNext']);
    Route::post('/api/recall', [QueueController::class, 'recall']);
    Route::post('/api/recall-history', [QueueController::class, 'recallHistory']);
    Route::post('/api/reset', [QueueController::class, 'reset']);
    Route::post('/api/note', [QueueController::class, 'updateNote']);
    Route::post('/api/save-settings', [SettingsController::class, 'saveDisplay']);
    Route::post('/api/save-slides', [SettingsController::class, 'saveSlides']);
    Route::post('/api/upload-image', [SettingsController::class, 'uploadImage']);
    Route::post('/api/change-password', [AdminController::class, 'changePassword']);
});
