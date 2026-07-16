<label for="name">Nama Lokasi</label>
<input id="name" name="name" value="{{ old('name', $location->name ?? '') }}" required>
<label for="description">Deskripsi</label>
<input id="description" name="description" value="{{ old('description', $location->description ?? '') }}">
<input type="hidden" name="is_active" value="0">
<label>
    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $location->is_active ?? true))>
    Lokasi aktif dan bisa dipilih di master barang
</label>
<div class="actions" style="margin-top: 16px;">
    <button class="button" type="submit">Simpan</button>
    <a class="button secondary" href="{{ route('locations.index') }}">Batal</a>
</div>
