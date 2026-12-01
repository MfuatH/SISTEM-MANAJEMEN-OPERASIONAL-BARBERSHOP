<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Forecasting\MonthlyRevenueHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ForecastUploadTest extends TestCase
{
    use DatabaseTransactions;

    private const HEADER = 'source_transaction_id,item_number,recorded_at_wib,barber_name,customer_name,item_type,item_name,quantity,unit_price,amount';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-15', 'Asia/Jakarta'));
        config([
            'forecasting.enabled' => true,
            'forecasting.snapshot_path' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'forecast-upload-'.Str::uuid().'.json',
        ]);
    }

    public function test_only_active_owners_can_access_history_upload(): void
    {
        $this->get(route('owner.forecasting.history.example'))->assertRedirect(route('login'));
        $this->post(route('owner.forecasting.history.preview'))->assertRedirect(route('login'));
        $this->post(route('owner.forecasting.history.store'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['disabled_at' => now()]));
        $this->post(route('owner.forecasting.history.preview'))->assertRedirect(route('login'));
    }

    public function test_csv_preview_and_save_reconcile_the_example_without_adding_income(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->get(route('owner.forecasting.history.example'))->assertDownload('histori-pemasukan-juli-oktober-2026.csv');

        $file = base_path('docs/contoh/histori-pemasukan-juli-oktober-2026.csv');
        $preview = $this->preview(new UploadedFile($file, 'histori.csv', 'text/csv', null, true));
        $this->assertSame(1783, $preview['transactions']);
        $this->assertSame(2085, $preview['items']);
        $this->assertSame(35273000, array_sum(array_column($preview['months'], 'revenue')));
        $this->assertDatabaseCount('historical_imports', 0);
        $this->get(route('owner.forecasting.index'))->assertOk()->assertSee('Pratinjau histori')->assertSee('Gunakan unggahan ini');

        $choices = array_fill_keys(array_keys($preview['sources']), 'import');
        $this->store($preview, $choices)->assertSessionHas('forecast_history_saved');
        $this->assertDatabaseHas('historical_imports', ['data_kind' => 'uploaded', 'imported_by' => $owner->id]);
        $window = app(MonthlyRevenueHistory::class)->window();
        $this->assertSame('available', $window['status']);
        $this->assertSame('uploaded', $window['data_kind']);
        $this->assertSame(['2026-08', '2026-09', '2026-10'], array_column($window['actual'], 'month'));
        $this->assertSame(['import', 'import', 'import'], array_column($window['actual'], 'source'));
        $this->getJson(route('owner.forecasting.data'))->assertOk()
            ->assertJsonPath('actual.0.source', 'import')->assertJsonPath('warnings', []);

        $preview = $this->preview(new UploadedFile($file, 'histori.csv', 'text/csv', null, true));
        $this->store($preview, $choices)->assertSessionHas('forecast_history_saved');
        $this->assertDatabaseCount('historical_imports', 1);
        $this->assertDatabaseCount('historical_monthly_revenues', 4);
        $this->assertDatabaseCount('forecast_month_sources', 4);
        $this->assertDatabaseCount('income_transactions', 0);
    }

    public function test_xlsx_and_csv_with_equivalent_rows_use_the_same_batch(): void
    {
        $this->actingAs(User::factory()->create());
        $row = 'TX-1,1,2026-10-20 09:00:00,Bayu,,service,Potong rambut,1,18000,18000';
        $preview = $this->preview($this->csv($row));
        $this->store($preview, ['2026-10-01' => 'import'])->assertSessionHas('forecast_history_saved');

        $path = tempnam(sys_get_temp_dir(), 'forecast-xlsx-');
        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues(explode(',', self::HEADER)));
            $writer->addRow(Row::fromValuesWithStyles(
                ['TX-1', 1, new \DateTimeImmutable('2026-10-20 09:00:00'), 'Bayu', null, 'service', 'Potong rambut', 1, 18000, 18000],
                [2 => new Style(format: 'yyyy-mm-dd hh:mm:ss')],
            ));
            $writer->close();
            $file = UploadedFile::fake()->createWithContent('histori.xlsx', File::get($path));
        } finally {
            unset($writer);
            File::delete($path);
        }

        $excel = $this->preview($file);
        $this->assertSame($preview['hash'], $excel['hash']);
        $this->store($excel, ['2026-10-01' => 'import'])->assertSessionHas('forecast_history_saved');
        $this->assertDatabaseCount('historical_imports', 1);
    }

    public function test_invalid_files_do_not_create_history(): void
    {
        $this->actingAs(User::factory()->create());
        $item = 'TX-1,1,2026-10-20 09:00:00,Bayu,,service,Potong rambut,1,18000,18000';
        foreach ([
            $item."\n".$item,
            str_replace('18000,18000', '18000,18001', $item),
            str_replace('2026-10-20', '2026-11-20', $item),
        ] as $rows) {
            $this->post(route('owner.forecasting.history.preview'), ['history_file' => $this->csv($rows)])
                ->assertRedirect(route('owner.forecasting.index'))->assertSessionHasErrors('history_file');
        }
        $this->post(route('owner.forecasting.history.preview'), [
            'history_file' => UploadedFile::fake()->createWithContent('rusak.xlsx', 'isi rusak'),
        ])->assertSessionHasErrors('history_file');
        $this->assertDatabaseCount('historical_imports', 0);
    }

    public function test_owner_can_keep_existing_source_and_confirms_full_month_before_replacing_it(): void
    {
        $this->actingAs(User::factory()->create());
        $history = app(MonthlyRevenueHistory::class);
        $history->selectSource('2026-10', 'application', null);
        $row = 'TX-1,1,2026-10-20 09:00:00,Bayu,,service,Potong rambut,1,18000,18000';

        $preview = $this->preview($this->csv($row));
        $this->assertSame('application', $preview['sources']['2026-10-01']);
        $this->store($preview, ['2026-10-01' => 'keep'], complete: false)->assertSessionHas('forecast_history_saved');
        $this->assertDatabaseHas('forecast_month_sources', ['month_start' => '2026-10-01', 'source' => 'application']);
        $this->assertDatabaseHas('historical_monthly_revenues', ['month_start' => '2026-10-01', 'is_complete' => false]);

        $preview = $this->preview($this->csv($row));
        $this->store($preview, ['2026-10-01' => 'import'], complete: false)->assertSessionHasErrors('complete');
        $this->store($preview, ['2026-10-01' => 'import'])->assertSessionHas('forecast_history_saved');
        $this->assertDatabaseHas('forecast_month_sources', ['month_start' => '2026-10-01', 'source' => 'import']);
        $this->assertDatabaseHas('historical_monthly_revenues', ['month_start' => '2026-10-01', 'is_complete' => true]);
    }

    public function test_an_intervening_source_change_preserves_existing_selection(): void
    {
        $this->actingAs(User::factory()->create());
        $preview = $this->preview($this->csv('TX-1,1,2026-10-20 09:00:00,Bayu,,service,Potong rambut,1,18000,18000'));
        app(MonthlyRevenueHistory::class)->selectSource('2026-10', 'application', null);
        $this->store($preview, ['2026-10-01' => 'import'])->assertSessionHasErrors('history_file');
        $this->assertDatabaseHas('forecast_month_sources', ['month_start' => '2026-10-01', 'source' => 'application']);
        $this->assertDatabaseCount('historical_imports', 0);
    }

    private function preview(UploadedFile $file): array
    {
        $this->post(route('owner.forecasting.history.preview'), ['history_file' => $file])
            ->assertRedirect(route('owner.forecasting.index'))->assertSessionHasNoErrors();
        $this->withCookie(config('session.cookie'), session()->getId());

        return session('forecast_history_preview');
    }

    private function store(array $preview, array $choices, bool $complete = true): TestResponse
    {
        $input = ['preview_token' => $preview['token'], 'sources' => $choices];

        return $this->post(route('owner.forecasting.history.store'), $complete ? $input + ['complete' => '1'] : $input);
    }

    private function csv(string $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('histori.csv', self::HEADER."\n".$rows."\n");
    }
}
