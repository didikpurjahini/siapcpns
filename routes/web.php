<?php

use App\Http\Controllers\ExamController;
use Illuminate\Support\Facades\Route;

Route::controller(ExamController::class)->group(function () {
    Route::get('/', 'home')->name('home')->block();
    Route::post('/mulai', 'start')->name('start')->block();
    Route::get('/ujian', 'show')->name('exam')->block();
    Route::post('/jawaban', 'save')->name('save')->block();
    Route::post('/selesai', 'finish')->name('finish')->block();
    Route::get('/hasil', 'result')->name('result')->block();
});
