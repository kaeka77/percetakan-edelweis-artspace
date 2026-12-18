@extends('admin.layout')
@section('title', $product->exists ? 'Edit produk' : 'Tambah produk')
@section('content')
    <a class="button button-outline admin-button-small" href="{{ route('admin.products') }}">Katalog</a>
    <div class="admin-heading"><h1>{{ $product->exists ? 'Edit produk' : 'Tambah produk' }}</h1></div>
    <form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="admin-card admin-form admin-form-fields">
        @csrf
        @if($product->exists)@method('PUT')@endif
        @php
            $definitions = collect($product->fields ?? [])->map(fn ($field) => implode(' | ', [$field['key'], $field['label'], ($field['type'] ?? null) === 'dimension' ? 'angka' : implode('; ', array_map(fn ($option) => isset($field['option_rates'][$option]) ? $option.'='.$field['option_rates'][$option] : $option, $field['options']))]))->implode("\n");
        @endphp
        <div class="field-grid">
            <label class="field"><span>Nama produk</span><input name="name" value="{{ old('name', $product->name) }}" required maxlength="100"></label>
            <label class="field"><span>Slug (alamat setelah /katalog/)</span><input name="slug" value="{{ old('slug', $product->slug) }}" required maxlength="100" pattern="[A-Za-z0-9_-]+"></label>
            <label class="field"><span>Kategori</span><select name="category" required>
                @foreach($categories as $category)<option value="{{ $category->slug }}" @selected(old('category', $product->category) === $category->slug)>{{ $category->name }}</option>@endforeach
            </select></label>
            <label class="field"><span>Urutan tampil</span><input type="number" name="position" value="{{ old('position', $product->position) }}" min="0" max="65535" required></label>
            <label class="field"><span>Skema harga</span><select name="unit">
                @foreach(['quote' => 'Minta penawaran', 'unit' => 'Per unit', 'area' => 'Per m²'] as $key => $label)<option value="{{ $key }}" @selected(old('unit', $product->unit) === $key)>{{ $label }}</option>@endforeach
            </select></label>
            <label class="field"><span>Tarif (Rp, untuk per unit atau m²)</span><input name="rate" type="number" min="1" max="100000000" value="{{ old('rate', $product->rate) }}"></label>
            <label class="field"><span>Biaya tambahan jasa desain (Rp)</span><input name="design_fee" type="number" min="0" max="100000000" value="{{ old('design_fee', $product->design_fee ?? 0) }}"></label>
            <label class="field"><span>Jumlah minimum</span><input name="minimum_quantity" type="number" min="1" max="10000" value="{{ old('minimum_quantity', $product->minimum_quantity) }}" required></label>
            <label class="field"><span>{{ $product->exists ? 'Ganti foto (opsional)' : 'Foto produk (opsional)' }}</span><input name="photo" type="file" accept="image/jpeg,image/png,image/webp"></label>
        </div>
        <label class="field"><span>Ringkasan katalog</span><input name="summary" value="{{ old('summary', $product->summary) }}" required maxlength="255"></label>
        <label class="field"><span>Deskripsi</span><textarea name="description" rows="4" required maxlength="3000">{{ old('description', $product->description) }}</textarea></label>
        <label class="field"><span>Spesifikasi</span><textarea name="definitions" rows="5" maxlength="5000" aria-describedby="specification-help">{{ old('definitions', $definitions) }}</textarea></label>
        <div class="admin-help" id="specification-help">
            <p>Satu baris per spesifikasi. Pisahkan kode, label, dan pilihan dengan tanda pipa. Pisahkan tiap pilihan dengan titik koma.</p>
            <code>warna | Warna | Putih; Hitam=2500</code>
            <p>Biaya setelah tanda sama dengan ditambahkan per unit untuk produk yang memakai tarif.</p>
            <p>Untuk tarif per m², tambahkan dua baris ukuran dalam cm.</p>
            <code>width | Lebar (cm) | angka</code><br><code>height | Tinggi (cm) | angka</code>
        </div>
        <input type="hidden" name="active" value="0"><input type="hidden" name="sample" value="0">
        <label class="check-field"><input type="checkbox" name="active" value="1" @checked(old('active', $product->active))> Tampilkan di katalog</label>
        <label class="check-field"><input type="checkbox" name="sample" value="1" @checked(old('sample', $product->sample))> Tandai tarif dan spesifikasi sebagai contoh</label>
        <input type="hidden" name="bulk_discount" value="0">
        <label class="check-field"><input type="checkbox" name="bulk_discount" value="1" @checked(old('bulk_discount', $product->bulk_discount))> Terapkan diskon grosir 10% (20+) dan 15% (50+)</label>
        <input type="hidden" name="featured_on_home" value="0">
        <label class="check-field"><input type="checkbox" name="featured_on_home" value="1" @checked(old('featured_on_home', $product->featured_on_home))> Prioritaskan di katalog beranda</label>
        <button class="button">Simpan produk</button>
    </form>
@endsection
