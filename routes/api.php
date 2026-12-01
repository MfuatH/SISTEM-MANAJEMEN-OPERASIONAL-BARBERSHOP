<?php

use App\Http\Controllers\ScheduledForecastController;
use Illuminate\Support\Facades\Route;

Route::post('forecasting/scheduled-refresh', ScheduledForecastController::class)
    ->middleware('throttle:10,1')
    ->name('forecasting.scheduled-refresh');
