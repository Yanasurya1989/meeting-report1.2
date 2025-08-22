<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MeetingReportController;

Route::get('/', function () {
    return redirect('/login');
});


Route::get('/login', [\App\Http\Controllers\AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login']);

Route::get('/register', [\App\Http\Controllers\AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register']);

Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');


Route::middleware('auth')->get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/meeting/create', [MeetingReportController::class, 'create'])->name('meeting.create');
    Route::post('/meeting/store', [MeetingReportController::class, 'store'])->name('meeting.store');
});
