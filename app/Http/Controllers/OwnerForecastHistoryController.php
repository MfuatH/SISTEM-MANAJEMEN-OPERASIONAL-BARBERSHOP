<?php

namespace App\Http\Controllers;

use App\Services\Forecasting\HistoryPackage;
use App\Services\Forecasting\MonthlyRevenueHistory;
use App\Services\Forecasting\UploadedHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OwnerForecastHistoryController extends Controller
{
    public const PREVIEW = 'forecast_history_preview';

    public function example(): BinaryFileResponse
    {
        return response()->download(base_path('docs/contoh/histori-pemasukan-juli-oktober-2026.csv'));
    }

    public function preview(Request $request, UploadedHistory $upload, MonthlyRevenueHistory $history): RedirectResponse
    {
        $request->session()->forget(self::PREVIEW);
        $input = $request->validate([
            'history_file' => ['required', 'file', 'extensions:csv,xlsx', 'mimes:csv,txt,xlsx', 'max:5120'],
        ], [
            'history_file.required' => 'Pilih file CSV atau XLSX.',
            'history_file.extensions' => 'Gunakan format CSV atau XLSX.',
            'history_file.mimes' => 'Isi file harus sesuai dengan format CSV atau XLSX.',
            'history_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $summary = $upload->summarize($input['history_file']);
        } catch (InvalidArgumentException $exception) {
            return to_route('owner.forecasting.index', status: 303)
                ->withErrors(['history_file' => $exception->getMessage()]);
        }

        $summary['sources'] = $history->uploadSources(array_column($summary['months'], 'month_start'));
        $summary['token'] = (string) Str::uuid();
        $request->session()->put(self::PREVIEW, $summary);

        return to_route('owner.forecasting.index', status: 303);
    }

    public function store(Request $request, MonthlyRevenueHistory $history): RedirectResponse
    {
        $input = $request->validate([
            'preview_token' => ['required', 'uuid'],
            'sources' => ['required', 'array'],
            'sources.*' => ['required', 'in:keep,import'],
            'complete' => ['sometimes', 'accepted'],
        ]);
        $preview = $request->session()->get(self::PREVIEW);
        if ($preview === null || ! hash_equals($preview['token'], $input['preview_token']) ||
            array_diff_key($input['sources'], $preview['sources']) ||
            array_diff_key($preview['sources'], $input['sources'])) {
            return to_route('owner.forecasting.index', status: 303)
                ->withErrors(['history_file' => 'Pratinjau berubah. Unggah ulang file untuk melanjutkan.']);
        }
        if (in_array('import', $input['sources'], true) && ! isset($input['complete'])) {
            return to_route('owner.forecasting.index', status: 303)->withInput()
                ->withErrors(['complete' => 'Konfirmasi bahwa data mencakup seluruh bulan yang akan dipakai.']);
        }

        try {
            // Keep lock acquisition ordered even when form data is reordered.
            ksort($input['sources']);
            $history->confirmUpload(HistoryPackage::fromUpload($preview), $input['sources'], $preview['sources'], $request->user()->getKey());
        } catch (LogicException $exception) {
            $request->session()->forget(self::PREVIEW);

            return to_route('owner.forecasting.index', status: 303)
                ->withErrors(['history_file' => $exception->getMessage()]);
        }

        $request->session()->forget(self::PREVIEW);

        return to_route('owner.forecasting.index', status: 303)->with('forecast_history_saved', true);
    }
}
