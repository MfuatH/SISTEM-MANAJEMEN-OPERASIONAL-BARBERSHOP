@if ($originalPrice === null)
    Belum ada harga jual
@else
    Rp{{ number_format((int) $item->effectivePrice(), 0, ',', '.') }}
    @if ($item->discount_percent !== null)
        <br>
        <small>Diskon {{ str_replace('.', ',', $item->discount_percent) }}% dari Rp{{ number_format((int) $originalPrice, 0, ',', '.') }}</small>
    @endif
@endif
