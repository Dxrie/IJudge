<?php

use App\Http\Controllers\Admin\ProblemController as AdminProblemController;
use App\Http\Controllers\Admin\ProblemImportController as AdminProblemImportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ScoreboardController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('problems.index'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/problems', [ProblemController::class, 'index'])->name('problems.index');
    Route::get('/problems/{problem}', [ProblemController::class, 'show'])->name('problems.show');
    Route::post('/problems/{problem}/run', [SubmissionController::class, 'run'])->name('problems.run');
    Route::post('/problems/{problem}/submit', [SubmissionController::class, 'store'])->name('problems.submit');

    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');

    Route::get('/scoreboard', [ScoreboardController::class, 'index'])->name('scoreboard.index');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.problems.index'))->name('dashboard');
    Route::get('/problems', [AdminProblemController::class, 'index'])->name('problems.index');
    Route::get('/problems/create', [AdminProblemController::class, 'create'])->name('problems.create');
    Route::get('/problems/import', [AdminProblemImportController::class, 'showImportForm'])->name('problems.import');
    Route::post('/problems/import', [AdminProblemImportController::class, 'import'])->name('problems.import.store');
    Route::get('/problems/template.yml', [AdminProblemImportController::class, 'downloadTemplate'])->name('problems.template');
    Route::post('/problems', [AdminProblemController::class, 'store'])->name('problems.store');
    Route::get('/problems/{problem}/edit', [AdminProblemController::class, 'edit'])->name('problems.edit');
    Route::put('/problems/{problem}', [AdminProblemController::class, 'update'])->name('problems.update');
    Route::delete('/problems/{problem}', [AdminProblemController::class, 'destroy'])->name('problems.destroy');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::post('/submissions/{submission}/rejudge', [SubmissionController::class, 'rejudge'])->name('submissions.rejudge');
    Route::delete('/submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
});
