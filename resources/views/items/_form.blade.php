<div class="row">
    <div>
        <label for="item_name">Nama Barang</label>
        <input id="item_name" name="item_name" value="{{ old('item_name', $item->name ?? '') }}" placeholder="Contoh: Pulpen" required>
    </div>
    <div>
        <label for="brand">Merek</label>
        <input id="brand" name="brand" value="{{ old('brand') }}" placeholder="Contoh: Joyko">
        @isset($item)
            <p class="muted" style="margin: 6px 0 0;">Kosongkan jika merek sudah menjadi bagian dari nama barang.</p>
        @endisset
    </div>
</div>
@php
    $currentCodeParts = isset($item) && $item->code ? explode('.', $item->code) : [];
    $currentSequence = count($currentCodeParts) >= 6 ? end($currentCodeParts) : '';
@endphp
<label>Kelompok dan Kode Barang</label>
<input id="category_id" name="category_id" type="hidden" value="{{ old('category_id', $item->category_id ?? '') }}">
<div class="item-code-grid">
    @for ($level = 0; $level < 5; $level++)
        <div>
            <label for="category_level_{{ $level + 1 }}">Level {{ $level + 1 }}</label>
            <select id="category_level_{{ $level + 1 }}" class="category-level-select" data-level="{{ $level }}">
                <option value="">Pilih</option>
            </select>
        </div>
    @endfor
    <div>
        <label for="item_sequence">Kode Barang</label>
        <input id="item_sequence" name="item_sequence" value="{{ old('item_sequence', $currentSequence) }}" inputmode="numeric" pattern="[0-9]{1,6}" placeholder="Auto">
    </div>
</div>
<div class="row" style="margin-top: 12px;">
    <div>
        <label for="full_code_preview">Preview Kode Lengkap</label>
        <input id="full_code_preview" value="{{ old('code', $item->code ?? '') }}" readonly placeholder="1.01.03.01.001.000001">
        <p id="category-selected-label" class="muted" style="margin: 6px 0 0;">Pilih level 1 sampai level 5. Kode barang boleh dikosongkan untuk nomor otomatis.</p>
    </div>
    <div>
        <label for="location_id">Lokasi</label>
        <select id="location_id" name="location_id">
            <option value="">Tanpa lokasi</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected(old('location_id', $item->location_id ?? '') == $location->id)>{{ $location->name }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="row">
    <div>
        <label for="stock_unit_id">Satuan Stok & Barang Keluar</label>
        <select id="stock_unit_id" name="stock_unit_id" required>
            <option value="">Pilih satuan</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('stock_unit_id', $item->stock_unit_id ?? '') == $unit->id)>{{ $unit->name }} — {{ $unit->symbol }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="purchase_unit_id">Satuan Pembelian</label>
        <select id="purchase_unit_id" name="purchase_unit_id" required>
            <option value="">Pilih satuan</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('purchase_unit_id', $item->purchase_unit_id ?? $item->stock_unit_id ?? '') == $unit->id)>{{ $unit->name }} — {{ $unit->symbol }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="purchase_unit_conversion">Isi per Satuan Pembelian</label>
        <input id="purchase_unit_conversion" name="purchase_unit_conversion" type="number" min="1" value="{{ old('purchase_unit_conversion', $item->purchase_unit_conversion ?? 1) }}" required>
    </div>
</div>
<div class="row">
    <div>
        <label for="stock">Stok Awal/Saat Ini di Lokasi Default</label>
        <input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $item->stock ?? 0) }}" required>
    </div>
    <div>
        <label for="minimum_stock">Batas Stok Rendah</label>
        <input id="minimum_stock" name="minimum_stock" type="number" min="0" value="{{ old('minimum_stock', $item->minimum_stock ?? 5) }}" required>
    </div>
    <div>
        <label for="approval_threshold">Batas Persetujuan Barang Keluar</label>
        <input id="approval_threshold" name="approval_threshold" type="number" min="1" value="{{ old('approval_threshold', $item->approval_threshold ?? 10) }}" required>
    </div>
</div>
<div class="row">
    <div>
        <input type="hidden" name="is_priority" value="0">
        <label>
            <input name="is_priority" type="checkbox" value="1" @checked(old('is_priority', $item->is_priority ?? false))>
            Barang prioritas
        </label>
    </div>
    <div>
        <input type="hidden" name="is_special_order" value="0">
        <label>
            <input name="is_special_order" type="checkbox" value="1" @checked(old('is_special_order', $item->is_special_order ?? false))>
            Pesanan khusus
        </label>
    </div>
    <div>
        <input type="hidden" name="is_active" value="0">
        <label>
            <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $item->is_active ?? true))>
            Barang aktif dan bisa dipakai transaksi
        </label>
    </div>
</div>
<label for="description">Keterangan</label>
<textarea id="description" name="description">{{ old('description', $item->description ?? '') }}</textarea>
<div class="item-image-field">
    <div>
        <label for="image">Foto Barang</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
        <p class="muted" style="margin: 6px 0 0;">JPG, PNG, atau WebP. Maksimal 2 MB. Gunakan foto dengan latar sederhana agar barang mudah dikenali.</p>
        @if (isset($item) && $item->image_path)
            <label class="item-image-remove">
                <input name="remove_image" type="checkbox" value="1">
                Hapus foto saat ini
            </label>
        @endif
    </div>
    @if (isset($item) && $item->image_url)
        <img class="item-image-preview" src="{{ $item->image_url }}" alt="Foto {{ $item->name }}">
    @endif
</div>
<div class="actions" style="margin-top: 16px;">
    <button class="button" type="submit">Simpan</button>
    <a class="button secondary" href="{{ route('items.index') }}">Batal</a>
</div>

@php
    $categoryOptions = $categories->map(fn ($category) => [
        'id' => $category->id,
        'code' => $category->code,
        'name' => $category->name,
        'display' => $category->display_name,
    ])->values();
@endphp

<script>
(() => {
    const categories = @json($categoryOptions);
    const hiddenInput = document.getElementById('category_id');
    const selectedLabel = document.getElementById('category-selected-label');
    const sequenceInput = document.getElementById('item_sequence');
    const fullCodePreview = document.getElementById('full_code_preview');
    const selects = [...document.querySelectorAll('.category-level-select')];
    const initialCategory = categories.find((category) => String(category.id) === String(hiddenInput.value));
    const selectedSegments = initialCategory?.code ? initialCategory.code.split('.') : [];

    const prefixAt = (level) => selectedSegments.slice(0, level).join('.');

    const matchingCategories = () => categories
        .filter((category) => category.code && category.code === selectedSegments.join('.'));

    const updateHiddenCategory = () => {
        const exactCategory = matchingCategories()[0];
        const isCompleteItemGroup = exactCategory && exactCategory.code.split('.').length === 5;
        hiddenInput.value = isCompleteItemGroup ? exactCategory.id : '';
        const sequence = sequenceInput.value.trim();
        const preview = isCompleteItemGroup
            ? `${exactCategory.code}.${sequence || 'AUTO'}`
            : null;
        fullCodePreview.value = preview || '';
        selectedLabel.textContent = exactCategory
            ? (isCompleteItemGroup ? 'Preview kode lengkap akan final setelah nomor barang diisi atau digenerate otomatis.' : `Lanjutkan sampai level 5: ${exactCategory.display}`)
            : 'Pilih level 1 sampai level 5. Kode barang boleh dikosongkan untuk nomor otomatis.';
    };

    const optionsForLevel = (level) => {
        const previousPrefix = prefixAt(level);
        const options = new Map();

        categories.forEach((category) => {
            if (! category.code) return;

            const parts = category.code.split('.');
            if (parts.length <= level) return;
            if (previousPrefix && ! category.code.startsWith(`${previousPrefix}.`)) return;

            const segment = parts[level];
            const prefix = parts.slice(0, level + 1).join('.');
            const exactCategory = categories.find((candidate) => candidate.code === prefix);
            options.set(segment, {
                value: segment,
                label: exactCategory ? `${segment} - ${exactCategory.name}` : segment,
            });
        });

        return [...options.values()].sort((a, b) => a.value.localeCompare(b.value, undefined, { numeric: true }));
    };

    const renderCascade = () => {
        selects.forEach((select, level) => {
            const options = optionsForLevel(level);
            select.innerHTML = '<option value="">Pilih</option>';
            select.disabled = level > 0 && ! selectedSegments[level - 1];

            options.forEach((option) => {
                const item = document.createElement('option');
                item.value = option.value;
                item.textContent = option.label;
                item.selected = selectedSegments[level] === option.value;
                select.appendChild(item);
            });
        });

        updateHiddenCategory();
    };

    selects.forEach((select) => {
        select.addEventListener('change', () => {
            const currentLevel = Number(select.dataset.level);
            selectedSegments.splice(currentLevel);
            if (select.value) {
                selectedSegments[currentLevel] = select.value;
            }
            renderCascade();
        });
    });
    sequenceInput.addEventListener('input', updateHiddenCategory);
    renderCascade();
})();
</script>
