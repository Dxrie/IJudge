<?php

use App\Http\Controllers\Admin\ProblemController as AdminProblemController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('problems.index'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/problems', [ProblemController::class, 'index'])->name('problems.index');
    Route::get('/problems/{problem}', [ProblemController::class, 'show'])->name('problems.show');
    Route::post('/problems/{problem}/submit', [SubmissionController::class, 'store'])->name('problems.submit');

    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.problems.index'))->name('dashboard');
    Route::get('/problems', [AdminProblemController::class, 'index'])->name('problems.index');
    Route::get('/problems/create', [AdminProblemController::class, 'create'])->name('problems.create');
    Route::post('/problems', [AdminProblemController::class, 'store'])->name('problems.store');
    Route::get('/problems/{problem}/edit', [AdminProblemController::class, 'edit'])->name('problems.edit');
    Route::put('/problems/{problem}', [AdminProblemController::class, 'update'])->name('problems.update');
    Route::delete('/problems/{problem}', [AdminProblemController::class, 'destroy'])->name('problems.destroy');
});
