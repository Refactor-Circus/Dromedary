<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Dromedary\Domains\Chart\Http\Controllers\ChartController;

Route::get('charts', [ChartController::class, 'index'])->name('charts.index');
Route::post('answers/{answer}/result', [ChartController::class, 'store'])->name('charts.store');
Route::get('charts/{chart}', [ChartController::class, 'show'])->name('charts.show');
Route::patch('charts/{chart}', [ChartController::class, 'update'])->name('charts.update');
Route::post('charts/{chart}/save', [ChartController::class, 'save'])->name('charts.save');
Route::delete('charts/{chart}/save', [ChartController::class, 'unsave'])->name('charts.unsave');
