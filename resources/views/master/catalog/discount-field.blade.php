<div class="field">
    <label for="discount_percent">Diskon (%)</label>
    <input id="discount_percent" name="discount_percent" type="number" min="0.01" max="99.99" step="0.01"
        value="{{ is_scalar(old('discount_percent', $item->discount_percent)) ? old('discount_percent', $item->discount_percent) : '' }}"
        aria-describedby="discount-help{{ $errors->has('discount_percent') ? ' discount-error' : '' }}"
        @error('discount_percent') aria-invalid="true" @enderror>
    <small id="discount-help">Opsional. Kosongkan lalu simpan untuk menghapus diskon.</small>
    @error('discount_percent')
        <p class="error" id="discount-error" role="alert">{{ $message }}</p>
    @enderror
    @if ($item->discount_percent !== null)
        <div class="actions">
            <button class="secondary" type="button" onclick="this.form.elements.discount_percent.value = ''; this.form.elements.discount_percent.focus();">
                Hapus diskon
            </button>
        </div>
    @endif
</div>
