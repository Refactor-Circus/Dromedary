<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Controllers\DefinitionController;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Controllers\TableNoteController;
use RefactorCircus\Dromedary\Domains\Knowledge\Http\Controllers\VerifiedQueryController;

Route::get('sources/{source}/definitions', [DefinitionController::class, 'index'])->name('definitions.index');
Route::post('sources/{source}/definitions', [DefinitionController::class, 'store'])->name('definitions.store');
Route::get('definitions/{definition}', [DefinitionController::class, 'show'])->name('definitions.show');
Route::patch('definitions/{definition}', [DefinitionController::class, 'update'])->name('definitions.update');
Route::delete('definitions/{definition}', [DefinitionController::class, 'destroy'])->name('definitions.destroy');
Route::get('sources/{source}/verified-queries', [VerifiedQueryController::class, 'index'])->name('verified-queries.index');
Route::post('sources/{source}/verified-queries', [VerifiedQueryController::class, 'store'])->name('verified-queries.store');
Route::get('verified-queries/{verifiedQuery}', [VerifiedQueryController::class, 'show'])->name('verified-queries.show');
Route::patch('verified-queries/{verifiedQuery}', [VerifiedQueryController::class, 'update'])->name('verified-queries.update');
Route::delete('verified-queries/{verifiedQuery}', [VerifiedQueryController::class, 'destroy'])->name('verified-queries.destroy');
Route::get('sources/{source}/table-notes', [TableNoteController::class, 'index'])->name('table-notes.index');
Route::post('sources/{source}/table-notes', [TableNoteController::class, 'store'])->name('table-notes.store');
Route::patch('table-notes/{tableNote}', [TableNoteController::class, 'update'])->name('table-notes.update');
Route::delete('table-notes/{tableNote}', [TableNoteController::class, 'destroy'])->name('table-notes.destroy');
