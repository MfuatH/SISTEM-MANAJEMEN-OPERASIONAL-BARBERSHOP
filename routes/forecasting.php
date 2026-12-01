<?php

use App\Http\Controllers\OwnerForecastController;
use App\Http\Controllers\OwnerForecastHistoryController;
use Illuminate\Support\Facades\Route;

Route::get('forecasting', [OwnerForecastController::class, 'index'])->name('forecasting.index');
Route::get('forecasting/data', [OwnerForecastController::class, 'data'])->name('forecasting.data');
Route::get('forecasting/history/example', [OwnerForecastHistoryController::class, 'example'])
    ->name('forecasting.history.example');
Route::post('forecasting/history/preview', [OwnerForecastHistoryController::class, 'preview'])
    ->middleware('throttle:12,1')->name('forecasting.history.preview');
Route::post('forecasting/history', [OwnerForecastHistoryController::class, 'store'])
    ->middleware('throttle:12,1')->name('forecasting.history.store');
Route::post('forecasting/refresh', [OwnerForecastController::class, 'refresh'])->middleware('throttle:3,1')->name('forecasting.refresh');
