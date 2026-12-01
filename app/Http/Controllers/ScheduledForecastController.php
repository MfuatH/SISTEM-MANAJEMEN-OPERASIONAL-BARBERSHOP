<?php

namespace App\Http\Controllers;

use App\Services\Forecasting\MonthlyForecast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ScheduledForecastController extends Controller
{
    public function __invoke(Request $request, MonthlyForecast $forecast): JsonResponse
    {
        $token = (string) config('forecasting.schedule_token');
        abort_if(strlen($token) < 32, 404);
        abort_unless(hash_equals($token, $request->bearerToken() ?? ''), 401);

        $status = $forecast->refresh(monthly: true);
        $code = in_array($status, ['processing', 'unavailable'], true) ? 503 : 200;

        return response()->json(['status' => $status], $code, ['Cache-Control' => 'private, no-store']);
    }
}
