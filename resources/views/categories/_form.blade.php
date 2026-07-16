@php
    $selectedParent = old('parent_id', $category->parent_id ?? '');
    $currentSegment = old('segment_code', isset($category) && $category->code ? str($category->code)->afterLast('.')->toString() : '');
    $parentCodes = ($parents ?? collect())->mapWithKeys(fn ($parent) => [$parent->id => $parent->code]);
@endphp

<div class="row">
    <div>
        <label for="parent_id">Induk Kelompok</label>
        <select id="parent_id" name="parent_id">
            <option value="">Tanpa induk</option>
            @foreach (($parents ?? collect()) as $parent)
                <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id ?? '') == $parent->id)>{{ $parent->display_name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="segment_code">Kode Level Ini</label>
        <input id="segment_code" name="segment_code" value="{{ $currentSegment }}" placeholder="Contoh: 1, 01, 03, 001" required>
        <p class="muted" style="margin: 6px 0 0;">Isi hanya segmen level ini. Kode lengkap dibuat otomatis dari induk.</p>
    </div>
</div>
<div class="card" style="box-shadow: none; margin: 0 0 14px; padding: 14px;">
    <p class="muted" style="margin: 0 0 6px;">Preview kode lengkap</p>
    <strong id="full-code-preview">{{ old('code', $category->code ?? '-') }}</strong>
</div>
<label for="name">Nama Kategori</label>
<input id="name" name="name" value="{{ old('name', $category->name ?? '') }}" required>
<label for="description">Deskripsi</label>
<input id="description" name="description" value="{{ old('description', $category->description ?? '') }}">
<input type="hidden" name="is_active" value="0">
<label>
    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $category->is_active ?? true))>
    Kategori aktif dan bisa dipilih di master barang
</label>
<div class="actions" style="margin-top: 16px;">
    <button class="button" type="submit">Simpan</button>
    <a class="button secondary" href="{{ route('categories.index') }}">Batal</a>
</div>

<script>
(() => {
    const parentSelect = document.getElementById('parent_id');
    const segmentInput = document.getElementById('segment_code');
    const preview = document.getElementById('full-code-preview');
    const parentCodes = @json($parentCodes);

    const updatePreview = () => {
        const parentCode = parentCodes[parentSelect.value] || '';
        const segment = segmentInput.value.trim();
        preview.textContent = segment ? [parentCode, segment].filter(Boolean).join('.') : '-';
    };

    parentSelect.addEventListener('change', updatePreview);
    segmentInput.addEventListener('input', updatePreview);
    updatePreview();
})();
</script>
