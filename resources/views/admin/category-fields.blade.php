<div class="field-grid">
    @unless($category)
        <label class="field"><span>Slug (contoh bahan-cetak)</span><input name="slug" required maxlength="80" pattern="[A-Za-z0-9_-]+"></label>
    @endunless
    <label class="field"><span>Nama kategori</span><input name="name" value="{{ $category?->name }}" required maxlength="80"></label>
    <label class="field"><span>Deskripsi singkat</span><input name="detail" value="{{ $category?->detail }}" required maxlength="120"></label>
    <label class="field"><span>Ikon</span><select name="icon">
        <option value="print" @selected($category?->icon === 'print')>Cetak</option>
        <option value="shirt" @selected($category?->icon === 'shirt')>Kaos</option>
        <option value="design" @selected($category?->icon === 'design')>Desain</option>
    </select></label>
</div>
