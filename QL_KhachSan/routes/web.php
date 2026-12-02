<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('NguoiDung/TrangChu', [
        'appName' => config('app.name'),
    ]);
})->name('home');
