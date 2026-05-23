<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaketController;
use App\Http\Controllers\Api\OpdController;
use App\Http\Controllers\Api\PenyediaController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PengadaanController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PenawaranController;

// ── Public routes (no auth needed) ──────────────────────────
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register-vendor', [AuthController::class, 'registerVendor']);

// ── Protected routes ─────────────────────────────────────────
Route::middleware('auth.token')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Dashboard
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Paket Pengadaan
    Route::get('/paket', [PaketController::class, 'index']);
    Route::post('/paket', [PaketController::class, 'store']);
    Route::get('/paket/{id}', [PaketController::class, 'show']);
    Route::put('/paket/{id}', [PaketController::class, 'update']);
    Route::post('/paket/{id}/setujui', [PaketController::class, 'setujui']);
    Route::put('/paket/{id}/tolak', [PaketController::class, 'tolak']);

    // OPD
    Route::get('/opd', [OpdController::class, 'index']);

    // Penyedia / Vendor
    Route::get('/penyedia', [PenyediaController::class, 'index']);
    Route::post('/penyedia', [PenyediaController::class, 'store']);

    // Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::put('/notifikasi/{id}/read', [NotifikasiController::class, 'markRead']);

    // Pengadaan Langsung (negosiasi vendor)
    Route::post('/pengadaan-langsung', [PengadaanController::class, 'store']);
    Route::get('/pengadaan-langsung', [PengadaanController::class, 'index']);

    // Penawaran
    Route::post('/penawaran', [PenawaranController::class, 'store']);
    Route::get('/penawaran', [PenawaranController::class, 'index']);
});