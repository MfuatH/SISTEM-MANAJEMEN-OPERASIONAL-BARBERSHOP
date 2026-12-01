<?php

namespace App\Services\Forecasting;

use App\Services\OwnerReport;
use Brick\Math\BigInteger;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Generator;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell\ErrorCell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Reader;
use ZipArchive;

final class UploadedHistory
{
    public const MAPPING_VERSION = 'upload-v1';

    private const MAX_ROWS = 20_000;

    private const HEADERS = [
        'source_transaction_id', 'item_number', 'recorded_at_wib', 'barber_name', 'customer_name',
        'item_type', 'item_name', 'quantity', 'unit_price', 'amount',
    ];

    public function summarize(UploadedFile $file): array
    {
        $xlsx = strtolower($file->getClientOriginalExtension()) === 'xlsx';
        $rows = $xlsx ? $this->xlsxRows($file->getPathname()) : $this->csvRows($file->getPathname());
        $firstOpenMonth = CarbonImmutable::now(OwnerReport::TIMEZONE)->startOfMonth()->toDateString();
        $transactions = [];
        $items = [];
        $months = [];
        $hasHeader = false;

        foreach ($rows as $line => $row) {
            if (! $hasHeader) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0] ?? '');
                if ($row !== self::HEADERS) {
                    throw new InvalidArgumentException('Header tidak cocok. Gunakan kolom pada file contoh.');
                }
                $hasHeader = true;

                continue;
            }

            if (count($items) >= self::MAX_ROWS) {
                throw new InvalidArgumentException('File dapat memuat hingga 20.000 baris item.');
            }
            if (count($row) !== count(self::HEADERS)) {
                throw new InvalidArgumentException("Jumlah kolom tidak sesuai pada baris $line.");
            }

            [$id, $number, $time, $barber, $customer, $type, $label, $quantity, $price, $amount] = $row;
            if (! mb_check_encoding($row, 'UTF-8') ||
                ! preg_match('/\A[A-Za-z0-9._-]{1,80}\z/', $id) ||
                ! self::timeIsValid($time) || $time >= $firstOpenMonth ||
                $barber === '' || mb_strlen($barber) > 120 || mb_strlen($customer) > 120) {
                throw new InvalidArgumentException("ID, waktu WIB, atau nama pada baris $line tidak valid. Gunakan bulan yang sudah selesai.");
            }
            $key = "$id:$number";
            if (isset($items[$key]) || ! preg_match('/\A[1-9]\d{0,5}\z/', $number) ||
                ! in_array($type, ['service', 'product'], true) || $label === '' || mb_strlen($label) > 255 ||
                ! preg_match('/\A[1-9]\d{0,5}\z/', $quantity) || ($type === 'service' && $quantity !== '1') ||
                ! preg_match('/\A[1-9]\d{0,14}\z/', $price) || ! preg_match('/\A[1-9]\d{0,20}\z/', $amount) ||
                ! BigInteger::of($price)->multipliedBy($quantity)->isEqualTo($amount)) {
                throw new InvalidArgumentException("Item duplikat atau rincian harga, jumlah, atau nominal tidak valid pada baris $line.");
            }

            $transaction = [$time, $barber, $customer];
            $month = substr($time, 0, 7).'-01';
            $months[$month] ??= ['month_start' => $month, 'revenue' => '0', 'transaction_count' => 0, 'is_complete' => false];
            if (! isset($transactions[$id])) {
                $months[$month]['transaction_count']++;
                $transactions[$id] = $transaction;
            } elseif ($transactions[$id] !== $transaction) {
                throw new InvalidArgumentException("Waktu atau nama berbeda untuk ID transaksi yang sama pada baris $line.");
            }
            $months[$month]['revenue'] = (string) BigInteger::of($months[$month]['revenue'])->plus($amount);
            $items[$key] = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
        }

        if ($items === []) {
            throw new InvalidArgumentException('File harus memuat minimal satu item transaksi.');
        }
        ksort($items, SORT_STRING);
        ksort($months, SORT_STRING);

        return [
            'hash' => hash('sha256', implode('', $items)),
            'months' => array_values($months),
            'transactions' => count($transactions),
            'items' => count($items),
        ];
    }

    private function csvRows(string $path): Generator
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new InvalidArgumentException('File CSV tidak dapat dibaca.');
        }

        try {
            for ($line = 1; ($row = fgetcsv($stream, escape: '')) !== false; $line++) {
                if ($row !== [null]) {
                    yield $line => array_map(fn ($value): string => trim((string) $value), $row);
                }
            }
        } finally {
            fclose($stream);
        }
    }

    private function xlsxRows(string $path): Generator
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('File XLSX tidak dapat dibaca.');
        }
        try {
            $bytes = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $bytes += $archive->statIndex($index)['size'];
                if ($bytes > 40 * 1024 * 1024) {
                    throw new InvalidArgumentException('Isi file XLSX melebihi kapasitas impor.');
                }
            }
        } finally {
            $archive->close();
        }

        $reader = new Reader;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $values = array_fill(0, count(self::HEADERS), '');
                    foreach ($row->cells as $column => $cell) {
                        $value = $cell->getValue();
                        if (! array_key_exists($column, $values)) {
                            if ($value !== null && $value !== '') {
                                throw new InvalidArgumentException("Jumlah kolom tidak sesuai pada baris $line.");
                            }

                            continue;
                        }
                        if ($cell instanceof FormulaCell || $cell instanceof ErrorCell ||
                            (! is_int($value) && ! is_float($value) && ! is_string($value) && $value !== null && ! $value instanceof DateTimeInterface)) {
                            throw new InvalidArgumentException("Gunakan nilai biasa tanpa rumus atau galat pada baris $line.");
                        }
                        if (is_float($value) && (! is_finite($value) || floor($value) !== $value || abs($value) >= 1e15)) {
                            throw new InvalidArgumentException("Gunakan bilangan bulat, atau simpan angka panjang sebagai teks pada baris $line.");
                        }

                        $values[$column] = match (true) {
                            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
                            is_float($value) => sprintf('%.0F', $value),
                            default => trim((string) $value),
                        };
                    }
                    yield $line => $values;
                }

                break;
            }
        } catch (OpenSpoutException $exception) {
            throw new InvalidArgumentException('Format file XLSX tidak valid.', previous: $exception);
        } finally {
            $reader->close();
        }
    }

    private static function timeIsValid(string $time): bool
    {
        return preg_match('/\A([1-9]\d{3})-(\d{2})-(\d{2}) (?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d\z/', $time, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
