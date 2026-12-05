<?php

use App\Http\Controllers\ExamPackageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [ExamPackageController::class, 'dashboard'])->name('dashboard');

    Route::get('/packages', [ExamPackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/create', [ExamPackageController::class, 'create'])->name('packages.create');
    Route::post('/packages', [ExamPackageController::class, 'store'])->name('packages.store');
    Route::get('/packages/{package}', [ExamPackageController::class, 'show'])->name('packages.show');
    Route::get('/packages/{package}/review', [ExamPackageController::class, 'review'])->name('packages.review');
    Route::patch('/packages/{package}/questions/{question}', [ExamPackageController::class, 'reviewQuestion'])->name('packages.questions.review');
    Route::post('/packages/{package}/cancel', [ExamPackageController::class, 'cancel'])->name('packages.cancel');
    Route::delete('/packages/{package}', [ExamPackageController::class, 'destroy'])->name('packages.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
