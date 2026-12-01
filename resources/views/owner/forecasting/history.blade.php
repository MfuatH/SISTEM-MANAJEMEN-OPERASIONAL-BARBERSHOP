<section class="forecast-chart" aria-labelledby="forecast-history">
    <h2 id="forecast-history">Unggah histori</h2>
    <form class="owner-form" method="post" enctype="multipart/form-data" action="{{ route('owner.forecasting.history.preview') }}">
        @csrf
        <div class="field">
            <label for="history-file">File CSV atau XLSX</label>
            <input id="history-file" name="history_file" type="file" accept=".csv,.xlsx" required
                aria-describedby="history-file-help @error('history_file') history-file-error @enderror"
                @error('history_file') aria-invalid="true" @enderror>
            <p class="owner-meta" id="history-file-help">Maksimal 5 MB. <a href="{{ route('owner.forecasting.history.example') }}">Unduh contoh CSV</a></p>
            @error('history_file')
                <p class="error" id="history-file-error">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit">Pratinjau file</button>
    </form>

    @if (session('forecast_history_saved'))
        <p class="owner-meta">Histori tersimpan. Jalankan pembaruan prediksi untuk memakai sumber yang dipilih.</p>
    @endif

    @if ($historyPreview)
        <form method="post" action="{{ route('owner.forecasting.history.store') }}">
            @csrf
            <input type="hidden" name="preview_token" value="{{ $historyPreview['token'] }}">
            <h3>Pratinjau histori</h3>
            <p class="owner-meta">{{ $historyPreview['transactions'] }} transaksi, {{ $historyPreview['items'] }} item</p>
            <div class="table-scroll owner-card">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Bulan WIB</th>
                            <th scope="col" class="number">Transaksi</th>
                            <th scope="col" class="number">Pemasukan</th>
                            <th scope="col">Sumber sekarang</th>
                            <th scope="col">Pilihan sumber</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($historyPreview['months'] as $month)
                            @php
                                $key = $month['month_start'];
                                $label = $monthLabel(substr($key, 0, 7));
                                $source = $historyPreview['sources'][$key];
                                $choice = old('sources.'.$key, $source === null ? 'import' : 'keep');
                            @endphp
                            <tr>
                                <th scope="row">{{ $label }}</th>
                                <td class="number">{{ $month['transaction_count'] }}</td>
                                <td class="number amount">{{ $money($month['revenue']) }}</td>
                                <td>{{ $source === null ? 'Belum ada' : ($source === 'application' ? 'Transaksi aplikasi' : 'Impor file') }}</td>
                                <td>
                                    <select name="sources[{{ $key }}]" aria-label="Sumber {{ $label }}">
                                        <option value="keep" @selected($choice === 'keep')>Pertahankan sumber</option>
                                        <option value="import" @selected($choice === 'import')>Gunakan unggahan ini</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @error('sources')
                <p class="error">{{ $message }}</p>
            @enderror
            @error('sources.*')
                <p class="error">{{ $message }}</p>
            @enderror
            @error('preview_token')
                <p class="error">{{ $message }}</p>
            @enderror
            <p>
                <label><input type="checkbox" name="complete" value="1" @checked(old('complete'))>
                    Data mencakup seluruh bulan yang saya pilih untuk dipakai.
                </label>
            </p>
            @error('complete')
                <p class="error">{{ $message }}</p>
            @enderror
            <button type="submit">Simpan histori</button>
        </form>
    @endif
</section>
