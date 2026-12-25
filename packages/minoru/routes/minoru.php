<?php

use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;
use Minoru\Laravel\Http\Controllers\ArticleController;
use Minoru\Laravel\Http\Controllers\FormController;
use Minoru\Laravel\Http\Controllers\FormFileController;
use Minoru\Laravel\Http\Controllers\FormResponseController;
use Minoru\Laravel\Http\Controllers\SettingController;

Route::prefix(config('minoru.forms.route_prefix', 'minoru/forms'))
    ->middleware(['web'])
    ->group(function () {
        Route::get('/{form}', [FormController::class, 'show'])->name('minoru.forms.show');

        Route::post('/{form}/responses', [FormResponseController::class, 'store'])
            ->middleware([HandlePrecognitiveRequests::class])
            ->name('minoru.forms.responses.store');

        Route::get('/{form}/responses/{response}', [FormResponseController::class, 'show'])
            ->name('minoru.forms.responses.show');

        Route::match(['put', 'patch'], '/{form}/responses/{response}', [FormResponseController::class, 'update'])
            ->middleware([HandlePrecognitiveRequests::class])
            ->name('minoru.forms.responses.update');

        Route::delete('/{form}/responses/{response}', [FormResponseController::class, 'destroy'])
            ->name('minoru.forms.responses.destroy');

        Route::get('/{form}/responses/{response}/files/{field}', [FormFileController::class, 'download'])
            ->name('minoru.forms.responses.files.download');
    });

Route::prefix(config('minoru.settings.route_prefix', 'minoru/settings'))
    ->middleware(['web'])
    ->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('minoru.settings.index');
        Route::get('/{slug}', [SettingController::class, 'show'])->name('minoru.settings.show');
    });

Route::prefix(config('minoru.articles.route_prefix', 'minoru/articles'))
    ->middleware(['web'])
    ->group(function () {
        Route::get('/', [ArticleController::class, 'index'])->name('minoru.articles.index');
        Route::get('/{slug}/meta', [ArticleController::class, 'meta'])->name('minoru.articles.meta');
        Route::get('/{slug}/content', [ArticleController::class, 'content'])->name('minoru.articles.content');
        Route::get('/{slug}', [ArticleController::class, 'show'])->name('minoru.articles.show');
    });
