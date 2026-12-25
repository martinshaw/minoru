<?php

use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;
use Minoru\Laravel\Http\Controllers\FormController;
use Minoru\Laravel\Http\Controllers\FormFileController;
use Minoru\Laravel\Http\Controllers\FormResponseController;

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
