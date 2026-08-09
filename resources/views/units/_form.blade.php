<div class="row">
    <div>
        <label for="name">Nama Satuan</label>
        <input id="name" name="name" value="{{ old('name', $unit->name ?? '') }}" placeholder="Contoh: Pieces" required>
    </div>
    <div>
        <label for="symbol">Singkatan</label>
        <input id="symbol" name="symbol" value="{{ old('symbol', $unit->symbol ?? '') }}" placeholder="Contoh: pcs" required>
        <span class="field-hint">Gunakan singkatan pendek tanpa spasi, misalnya pcs, dus, atau liter.</span>
    </div>
</div>
<label for="description">Keterangan</label>
<textarea id="description" name="description">{{ old('description', $unit->description ?? '') }}</textarea>
<input type="hidden" name="is_active" value="0">
<label class="checkbox-row"><input name="is_active" type="checkbox" value="1" @checked(old('is_active', $unit->is_active ?? true))> Satuan aktif dan dapat dipilih</label>
<div class="actions form-actions">
    <button class="button" type="submit">Simpan</button>
    <a class="button secondary" href="{{ route('units.index') }}">Batal</a>
</div>
