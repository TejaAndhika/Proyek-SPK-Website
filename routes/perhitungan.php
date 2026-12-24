<?php

use App\Http\Controllers\AhpController;
use App\Http\Controllers\PerhitunganController;
use Illuminate\Support\Facades\Route;

Route::get('/ahp', [AhpController::class, 'index'])->name('ahp.index');
Route::post('/ahp', [AhpController::class, 'simpan'])->name('ahp.simpan');
Route::post('/hitung', [PerhitunganController::class, 'hitung'])->name('hitung');
Route::get('/perhitungan/{metode}', [PerhitunganController::class, 'tampil'])
    ->whereIn('metode', ['saw', 'wp', 'topsis', 'ahp-topsis'])->name('perhitungan');