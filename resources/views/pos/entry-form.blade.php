@extends('auth.owner-layout')

@section('title', $productSale ? 'Penjualan produk' : 'Pencatatan layanan')
@section('body-class', 'theme-dark pos')
@section('main-class', 'pos-page')

@section('content')
    <div class="pos-heading">
        <a class="pos-back" href="{{ route('barber.dashboard') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke dashboard
        </a>
        <h1>{{ $productSale ? 'Penjualan produk' : 'Pencatatan layanan' }}</h1>
        <p>Kapster <strong>{{ session('barber_name') }}</strong></p>
    </div>

    @if ($errors->any())
        <ul class="error pos-alert pos-alert-error" role="alert">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    @if ($productSale && $products->isEmpty())
        <p class="pos-card pos-pad">Belum ada produk aktif dengan harga jual.</p>
    @elseif (! $productSale && $services->isEmpty())
        <p class="pos-card pos-pad">Belum ada layanan aktif.</p>
    @else
        <form id="income-form" class="pos-form" method="post" action="{{ route($productSale ? 'barber.products.store' : 'barber.entries.store') }}">
            @csrf
            <div class="field pos-card pos-pad">
                <label for="customer-name">Nama pelanggan (opsional)</label>
                <input id="customer-name" name="customer_name" maxlength="120"
                    value="{{ is_string(old('customer_name')) ? old('customer_name') : '' }}">
            </div>

            <div @class(['entry-columns' => ! $productSale && $products->isNotEmpty()])>
                @unless ($productSale)
                    <fieldset>
                        <legend>Layanan</legend>
                        <div id="services-items"></div>
                        <button type="button" class="secondary" id="services-add">Tambah layanan</button>
                    </fieldset>
                    <template id="services-row">
                        <div class="entry-row">
                            <label>Layanan
                                <select data-field="service_id" data-item required>
                                    <option value="">Pilih layanan</option>
                                    @foreach ($services as $service)
                                        @php($price = $service->effectivePrice())
                                        <option value="{{ $service->id }}" data-price="Rp{{ number_format((int) $price, 0, ',', '.') }}"
                                            data-amount="{{ $price }}" data-original-amount="{{ $service->current_price }}"
                                            data-discount-percent="{{ $service->discount_percent }}">{{ $service->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <input type="hidden" data-field="quoted_price">
                            <p>Harga <output data-price-output aria-live="polite">—</output></p>
                            <button type="button" class="secondary" data-remove>Hapus layanan</button>
                        </div>
                    </template>

                @endunless

                @if ($products->isNotEmpty())
                    <fieldset>
                        <legend>{{ $productSale ? 'Produk dijual' : 'Produk dijual (opsional)' }}</legend>
                        <div id="products-items"></div>
                        <button type="button" class="secondary" id="products-add">Tambah produk</button>
                    </fieldset>
                    <template id="products-row">
                        <div class="entry-row">
                            <label>Produk dijual
                                <select data-field="product_id" data-item required>
                                    <option value="">Pilih produk</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-amount="{{ $product->effectivePrice() }}"
                                            data-original-amount="{{ $product->sale_price }}" data-discount-percent="{{ $product->discount_percent }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Jumlah
                                <input type="number" min="1" max="4294967295" step="1" value="1" data-field="quantity" required>
                            </label>
                            <input type="hidden" data-field="quoted_price">
                            <p>Harga satuan <output data-price-output aria-live="polite">—</output></p>
                            <button type="button" class="secondary" data-remove>Hapus produk</button>
                        </div>
                    </template>
                @endif
            </div>

            <noscript><p class="pos-alert pos-alert-error">Aktifkan JavaScript untuk memilih item dan melihat harga.</p></noscript>
            <input type="hidden" name="request_key" value="{{ $requestKey }}">
            <input type="hidden" name="request_signature" value="{{ $requestSignature }}">

            <div class="pos-summary">
                <p class="pos-total"><span>Total</span> <output id="income-total" aria-live="polite">—</output></p>
                <button type="submit" id="save-entry" disabled>Simpan</button>
            </div>
        </form>

        <script>
            const incomeForm = document.getElementById('income-form');
            const saveEntry = document.getElementById('save-entry');
            const totalOutput = document.getElementById('income-total');
            const productSale = {{ $productSale ? 'true' : 'false' }};
            const rupiah = new Intl.NumberFormat('id-ID');
            const percent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
            const groups = [
                { key: 'services', required: !productSale, old: {{ Illuminate\Support\Js::from(old('services', [])) }} },
                { key: 'products', required: productSale, old: {{ Illuminate\Support\Js::from(old('products', [])) }} },
            ].map(group => ({
                ...group,
                items: document.getElementById(group.key + '-items'),
                template: document.getElementById(group.key + '-row'),
                add: document.getElementById(group.key + '-add'),
            })).filter(group => group.items);

            function refresh() {
                let total = 0n;
                let ready = true;
                for (const group of groups) {
                    const rows = [...group.items.children];
                    if (group.required && rows.length === 0) {
                        ready = false;
                    }

                    rows.forEach((row, index) => {
                        for (const field of row.querySelectorAll('[data-field]')) {
                            field.name = group.key + '[' + index + '][' + field.dataset.field + ']';
                        }
                        const selected = row.querySelector('[data-item]').selectedOptions[0];
                        const amount = selected?.dataset.amount ?? '';
                        const quantity = row.querySelector('[data-field="quantity"]')?.value ?? '1';
                        row.querySelector('[data-field="quoted_price"]').value = amount;
                        let priceLabel = amount ? 'Rp' + rupiah.format(BigInt(amount)) : '—';
                        if (amount && selected.dataset.discountPercent) {
                            const discount = percent.format(Number(selected.dataset.discountPercent));
                            const original = rupiah.format(BigInt(selected.dataset.originalAmount));
                            priceLabel += ' (diskon ' + discount + '% dari Rp' + original + ')';
                        }
                        row.querySelector('[data-price-output]').textContent = priceLabel;
                        row.querySelector('[data-remove]').disabled = group.required && rows.length === 1;
                        if (!amount || !/^[1-9][0-9]*$/.test(quantity) || BigInt(quantity) > 4294967295n) {
                            ready = false;
                            return;
                        }
                        total += BigInt(amount) * BigInt(quantity);
                    });
                }

                totalOutput.textContent = ready ? 'Rp' + rupiah.format(total) : '—';
                saveEntry.disabled = !ready;
            }

            function addRow(group, initial = {}) {
                const row = group.template.content.firstElementChild.cloneNode(true);
                for (const field of row.querySelectorAll('[data-field]')) {
                    const value = initial?.[field.dataset.field];
                    if (typeof value === 'string' || typeof value === 'number') {
                        field.value = value;
                    }
                }
                row.querySelector('[data-remove]').addEventListener('click', () => {
                    row.remove();
                    refresh();
                    group.add.focus();
                });
                group.items.append(row);
                return row;
            }

            for (const group of groups) {
                for (const initial of Array.isArray(group.old) ? group.old : []) {
                    addRow(group, initial);
                }
                if (group.required && !group.items.children.length) {
                    addRow(group);
                }
                group.add.addEventListener('click', () => {
                    addRow(group).querySelector('[data-item]').focus();
                    refresh();
                });
            }
            incomeForm.addEventListener('input', refresh);
            incomeForm.addEventListener('change', refresh);
            refresh();
        </script>
    @endif
@endsection
