<?php

namespace App\Services\Forecasting;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;

final class ForecastSnapshot
{
    public function read(): ?array
    {
        try {
            $payload = config('forecasting.snapshot_store') === 'database'
                ? DB::table('forecast_snapshots')->where('id', 1)->value('payload')
                : File::get(config('forecasting.snapshot_path'));
            $snapshot = $payload === null ? null : json_decode($payload, true, 32, JSON_THROW_ON_ERROR);
        } catch (FileNotFoundException|JsonException) {
            return null;
        }

        return is_string($snapshot['fingerprint'] ?? null) && isset($snapshot['response']['status']) ? $snapshot : null;
    }

    public function write(array $snapshot): void
    {
        $payload = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);

        if (config('forecasting.snapshot_store') === 'database') {
            DB::table('forecast_snapshots')->upsert(['id' => 1, 'payload' => $payload], ['id'], ['payload']);

            return;
        }

        $path = config('forecasting.snapshot_path');
        File::ensureDirectoryExists(dirname($path), 0700);
        File::replace($path, $payload, 0600);
    }
}
