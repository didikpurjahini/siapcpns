<?php

use App\Http\Controllers\{AccountController, AdminController, ExamController, GoogleController};
use Illuminate\Support\Facades\Route;

Route::get('/', [ExamController::class,'home'])->name('home');
Route::middleware('guest')->group(function () {
    Route::prefix('auth/google')->controller(GoogleController::class)->group(function () {
        Route::get('/', 'start')->name('google.start')->middleware('throttle:15,1');
        Route::get('/callback', 'callback')->middleware('throttle:20,1');
        Route::get('/konfirmasi', 'confirm')->name('google.confirm');
        Route::post('/konfirmasi', 'complete')->middleware('throttle:6,1');
    });
    Route::view('/login','account',['register'=>false])->name('login');
    Route::view('/daftar','account',['register'=>true]);
    Route::post('/login',[AccountController::class,'login'])->middleware('throttle:8,1');
    Route::post('/daftar',[AccountController::class,'register'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/keluar',[AccountController::class,'logout']);
    Route::controller(ExamController::class)->group(function () {
        Route::post('/mulai', 'start')->name('start');
        Route::get('/ujian', 'show')->name('exam');
        Route::post('/jawaban', 'save')->name('save');
        Route::post('/selesai', 'finish')->name('finish');
        Route::get('/hasil/{id?}', 'result')->name('result')->whereUuid('id');
        Route::get('/ranking','ranking');
    });
    Route::prefix('admin')->middleware('can:admin')->controller(AdminController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/paket','create');
        Route::get('/paket/{id}', 'edit');
        Route::post('/paket/{id}', 'update');
        Route::get('/paket/{id}/soal/{qid?}', 'form');
        Route::post('/paket/{id}/soal/{qid?}', 'save');
    });
});
