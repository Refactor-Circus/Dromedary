<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Dromedary\Domains\Source\Http\Controllers\SourceController;

Route::get('sources', [SourceController::class, 'index'])->name('sources.index');
Route::get('sources/{source}', [SourceController::class, 'show'])->name('sources.show');
