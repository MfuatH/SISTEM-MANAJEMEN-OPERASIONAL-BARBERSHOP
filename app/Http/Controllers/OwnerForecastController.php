<?php

namespace App\Http\Controllers;

use App\Services\Forecasting\MonthlyForecast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OwnerForecastController extends Controller
{
    public function index(Request $request, MonthlyForecast $forecast): Response
    {
        return response()->view('owner.forecasting.index', [
            'forecast' => $forecast->status(),
            'historyPreview' => $request->session()->get(OwnerForecastHistoryController::PREVIEW),
        ])
            ->header('Cache-Control', 'private, no-store');
    }

    public function data(MonthlyForecast $forecast): JsonResponse
    {
        return response()->json($forecast->status())->header('Cache-Control', 'private, no-store');
    }

    public function refresh(MonthlyForecast $forecast): RedirectResponse
    {
        $forecast->refresh(force: true);

        return to_route('owner.forecasting.index', status: 303);
    }
}
