<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - EDUSAFE
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. PINTU MASUK UTAMA
// ==========================================
Route::redirect('/', '/login');

// ==========================================
// 2. MODUL AUTENTIKASI (Guest Only)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->name('login.post');

        Route::get('/register', 'showRegister')->name('register');
        Route::post('/register', 'register')->name('register.post');
    });

    Route::view('/lupa-password', 'auth.lupa-password')->name('forgot-password');
});

// ==========================================
// 3. MODUL SISWA (Authenticated Only)
// ==========================================
Route::middleware('auth')->group(function () {

    // Proses Keluar Akun
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Beranda Utama Siswa
    Route::get('/beranda', [SiswaController::class, 'home'])->name('home');

    // Sub-Modul Siswa
    Route::prefix('siswa')->name('siswa.')->controller(SiswaController::class)->group(function () {
        Route::get('/materi', 'materi')->name('materi');
        Route::get('/materi/{id}', 'bacaMateri')->name('baca-materi');
        Route::post('/materi/{id}/catat-waktu', 'catatWaktuBaca')->whereNumber('id')->name('materi.catat-waktu');

        Route::get('/kuis/{id?}', 'kuis')->name('kuis');
        Route::post('/kuis/submit', 'submitKuis')->name('kuis.submit');

        Route::get('/nilai', 'nilai')->name('nilai');
        Route::get('/evaluasi', 'evaluasiSiswa')->name('evaluasi-siswa');
        Route::get('/rekap', 'rekap')->name('rekap');

        // Rute untuk menampilkan list card materi review
        Route::get('/review-jawaban', 'review')->name('review');

        // Rute untuk menampilkan detail soal berdasarkan ID materi
        Route::get('/review-jawaban/{id}', 'reviewDetail')->name('review.detail');
    });

});

// ==========================================
// 4. MODUL ADMIN (Hanya untuk Administrator)
// ==========================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/data-pelajar', [AdminController::class, 'dataPelajar'])->name('data-pelajar');
    Route::get('/evaluasi/{id?}', [AdminController::class, 'evaluasi'])->whereNumber('id')->name('evaluasi');
    Route::post('/evaluasi/{id}', [AdminController::class, 'storeEvaluasi'])->whereNumber('id')->name('evaluasi.store');

    Route::get('/laporan', [AdminController::class, 'laporan'])->name('laporan');
    Route::get('/rekap', [AdminController::class, 'rekap'])->name('rekap');

    Route::post('/materi/store', [AdminController::class, 'storeMateri'])->name('materi.store');
    Route::put('/materi/{id}', [AdminController::class, 'updateMateri'])->whereNumber('id')->name('materi.update');
    Route::delete('/materi/{id}', [AdminController::class, 'destroyMateri'])->whereNumber('id')->name('materi.destroy');

    Route::post('/kuis/store', [AdminController::class, 'storeSoalKuis'])->name('kuis.store');
    Route::post('/kuis/store-ajax', [AdminController::class, 'storeSoalKuis'])->name('kuis.storeAjax');
    Route::put('/kuis/{id}', [AdminController::class, 'updateSoalKuis'])->whereNumber('id')->name('kuis.update');
    Route::delete('/kuis/{id}', [AdminController::class, 'destroySoalKuis'])->whereNumber('id')->name('kuis.destroy');
});