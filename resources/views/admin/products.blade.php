@extends('admin.layout')
@section('title', 'Katalog')
@section('content')
    <div class="admin-heading admin-heading-row"><div><h1 id="products-title">Katalog produk</h1><p>Kelola produk, harga, dan spesifikasi.</p></div><a class="button" href="{{ route('admin.products.create') }}">Tambah produk</a></div>
    <form class="admin-filters" method="get" action="{{ route('admin.products') }}">
        <label class="field"><span>Cari produk</span><input name="cari" value="{{ $search }}" maxlength="100"></label>
        <label class="field"><span>Kategori</span><select name="kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $entry)<option value="{{ $entry->slug }}" @selected($entry->slug === $category)>{{ $entry->name }}</option>@endforeach
        </select></label>
        <label class="field"><span>Status</span><select name="status">
            <option value="">Semua status</option>
            <option value="aktif" @selected($visibility === 'aktif')>Aktif</option>
            <option value="arsip" @selected($visibility === 'arsip')>Arsip</option>
        </select></label>
        <button class="button">Terapkan</button>
        @if($search !== '' || $category !== '' || $visibility !== '')<a class="button button-outline" href="{{ route('admin.products') }}">Reset</a>@endif
    </form>

    <section class="admin-card">
        <div class="admin-table-scroll" tabindex="0" role="region" aria-labelledby="products-title">
            <table class="admin-table">
                <thead><tr><th scope="col">Produk</th><th scope="col">Kategori</th><th scope="col">Harga</th><th scope="col">Tampilan</th><th scope="col">Kelola</th></tr></thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <th scope="row">{{ $product->name }} @if($product->featured_on_home)<small class="admin-product-note">Pilihan beranda</small>@endif</th>
                            <td>{{ $product->categoryName() }}</td>
                            <td>{{ $product->priceLabel() }}</td>
                            <td>{{ $product->active ? 'Aktif' : 'Arsip' }}</td>
                            <td><div class="admin-actions">
                                <a class="button button-outline admin-button-small" href="{{ route('admin.products.edit', $product) }}" aria-label="Edit {{ $product->name }}">Edit</a>
                                <x-admin-visibility :action="route('admin.products.status', $product)" :active="$product->active" :label="$product->name" />
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $products->links('admin.pagination') }}
    <section class="admin-card admin-form admin-category-list">
        <h2>Kategori</h2>
        <details><summary>Tambah kategori</summary>
            <form method="post" action="{{ route('admin.categories.store') }}" class="admin-form-fields">
                @csrf @include('admin.category-fields', ['category' => null])
                <button class="button">Tambah kategori</button>
            </form>
        </details>
        @foreach($categories as $category)
            <details><summary>{{ $category->name }}</summary>
                <form method="post" action="{{ route('admin.categories.update', $category) }}" class="admin-form-fields">
                    @csrf @method('PUT')
                    @include('admin.category-fields')
                    <button class="button">Simpan kategori</button>
                </form>
                @if(!array_key_exists($category->slug, config('landing.services')) && $category->products_count === 0 && $category->projects_count === 0)
                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}">
                        @csrf @method('DELETE')
                        <button class="button button-outline" type="submit" aria-label="Hapus kategori {{ $category->name }}">Hapus kategori kosong</button>
                    </form>
                @endif
            </details>
        @endforeach
    </section>
@endsection
