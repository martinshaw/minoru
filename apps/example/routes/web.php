<?php

use App\Http\Controllers\JournalController;
use App\Http\Controllers\StudioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StudioController::class, 'home'])->name('home');
Route::get('/services', [StudioController::class, 'services'])->name('services');
Route::get('/work', [StudioController::class, 'work'])->name('work');
Route::get('/careers', [StudioController::class, 'careers'])->name('careers');
Route::get('/about', [StudioController::class, 'about'])->name('about');
Route::get('/contact', [StudioController::class, 'contact'])->name('contact');
Route::get('/blog', [JournalController::class, 'index'])->name('blog');
Route::get('/blog/search', [JournalController::class, 'search'])->name('blog.search');
Route::get('/blog/{slug}', [JournalController::class, 'show'])->name('blog.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/feedback', [StudioController::class, 'client'])->name('client');
    Route::redirect('dashboard', '/feedback')->name('dashboard');
});

require __DIR__.'/settings.php';
