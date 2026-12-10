<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Controllers\ChartController;
use RefactorCircus\Dromedary\Domains\Dashboard\Http\Controllers\DashboardController;

Route::get('charts/{chart}', [ChartController::class, 'show'])->name('charts.show');
Route::get('dashboards', [DashboardController::class, 'index'])->name('dashboards.index');
Route::post('dashboards', [DashboardController::class, 'store'])->name('dashboards.store');
Route::get('dashboards/{dashboard}', [DashboardController::class, 'show'])->name('dashboards.show');
Route::patch('dashboards/{dashboard}', [DashboardController::class, 'update'])->name('dashboards.update');
Route::delete('dashboards/{dashboard}', [DashboardController::class, 'destroy'])->name('dashboards.destroy');
Route::post('dashboards/{dashboard}/charts', [DashboardController::class, 'pin'])->name('dashboards.pin');
Route::delete('dashboards/{dashboard}/charts/{chart}', [DashboardController::class, 'unpin'])->name('dashboards.unpin');
