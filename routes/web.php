<?php

use App\Http\Controllers\BankSoalController;
use App\Http\Controllers\ExamPackageController;
use App\Http\Controllers\KoreksiController;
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
    Route::get('/dashboard', [BankSoalController::class, 'dashboard'])->name('dashboard');

    Route::get('/packages', [BankSoalController::class, 'index'])->name('packages.index');
    Route::get('/packages/create', [BankSoalController::class, 'create'])->name('packages.create');
    Route::post('/packages', [BankSoalController::class, 'store'])->name('packages.store');
    Route::post('/packages/demo', [BankSoalController::class, 'demo'])->name('packages.demo');
    Route::get('/packages/demo/sample-pdf', [BankSoalController::class, 'samplePdf'])->name('packages.demo.pdf');
    Route::get('/packages/{package}', [BankSoalController::class, 'show'])->name('packages.show');
    Route::get('/packages/{package}/review', [BankSoalController::class, 'review'])->name('packages.review');
    Route::patch('/packages/{package}/questions/{question}', [BankSoalController::class, 'reviewQuestion'])->name('packages.questions.review');
    Route::post('/packages/{package}/questions/approve-all', [BankSoalController::class, 'approveAll'])->name('packages.questions.approve-all');
    Route::post('/packages/{package}/assemble', [BankSoalController::class, 'assemble'])->name('packages.assemble');
    Route::get('/packages/{package}/export/{paketKode}/{type}/{format}', [BankSoalController::class, 'export'])->name('packages.export');
    Route::post('/packages/{package}/cancel', [BankSoalController::class, 'cancel'])->name('packages.cancel');
    Route::delete('/packages/{package}', [BankSoalController::class, 'destroy'])->name('packages.destroy');

    Route::get('/koreksi', [KoreksiController::class, 'index'])->name('koreksi.index');
    Route::get('/koreksi/create', [KoreksiController::class, 'create'])->name('koreksi.create');
    Route::post('/koreksi', [KoreksiController::class, 'store'])->name('koreksi.store');
    Route::get('/koreksi/{unggahan}', [KoreksiController::class, 'show'])->name('koreksi.show');
    Route::get('/koreksi/{unggahan}/hasil', [KoreksiController::class, 'hasil'])->name('koreksi.hasil');
    Route::get('/koreksi/{unggahan}/hasil/csv', [KoreksiController::class, 'exportCsv'])->name('koreksi.hasil.csv');
    Route::patch('/koreksi/{unggahan}/lembar/{lembar}', [KoreksiController::class, 'konfirmasi'])->name('koreksi.lembar.konfirmasi');
    Route::get('/koreksi/{unggahan}/lembar/{lembar}/gambar', [KoreksiController::class, 'gambar'])->name('koreksi.lembar.gambar');
    Route::get('/koreksi/{unggahan}/lembar/{lembar}/debug', [KoreksiController::class, 'debug'])->name('koreksi.lembar.debug');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/data', [ProfileController::class, 'clearData'])->name('profile.clear-data');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
