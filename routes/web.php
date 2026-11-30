<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Controllers\ChangeLogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SkillTreeController;
use App\Http\Controllers\WarController;
use App\Http\Controllers\WarPlayerController;
use App\Http\Controllers\WarWeekController;
use App\Http\Controllers\LocaleController;

Route::middleware([LocaleMiddleware::class])->group(function () {
    Route::get('/', HomeController::class)->name('Home');
    Route::get('/changelog', [ChangeLogController::class, 'index'])->name('Changelog');
    Route::get('/war/{war?}', [WarController::class, 'show'])
        ->where('war', '\d{4}-\d{2}-\d{2}-\d{2}')
        ->name('war');
    Route::get('/war/week/{date?}', WarWeekController::class)
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('war.week');
    Route::get('/war/player/{character}/{week?}', WarPlayerController::class)
        ->whereNumber('character')
        ->where('week', '\d{4}-\d{2}-\d{2}')
        ->name('war.player');

    Route::get('/{class}', [SkillTreeController::class, 'show'])
        ->whereIn('class', SkillTreeController::CLASSES)
        ->name('skill-tree.show');
    Route::get('/locale/{locale}', LocaleController::class)
        ->whereIn('locale', array_keys(config('app.supported_locales')))
        ->name('locale.switch');

    Route::fallback(fn () => abort(404));
});
