@extends('storefront.layout')

@section('title', 'Katalog')

@section('content')
    <x-store-page-intro id="catalog-title" title="Katalog produk" :back-url="route('home')" back-label="Beranda" page-label="Katalog" image="media/printing-hero.webp">
        Pilih kebutuhan desain, cetak, atau souvenir. Atur ukuran dan spesifikasinya sebelum memesan.
    </x-store-page-intro>

    <section class="wrap catalog-listing" aria-label="Produk dan jasa">
        <nav class="catalog-filters" aria-label="Filter katalog">
            <a href="{{ route('catalog') }}" @if($category === null) aria-current="page" @endif>Semua layanan</a>
            @foreach($categories as $key => $entry)
                <a href="{{ route('catalog', ['kategori' => $key]) }}" @if($category === $key) aria-current="page" @endif>{{ $entry['name'] }}</a>
            @endforeach
        </nav>
        <div class="catalog-results">
            <h2>{{ $category ? $categories[$category]['name'] : 'Semua layanan' }}</h2>
            <span>{{ $products->count() }} produk</span>
        </div>
        @if($products->isEmpty())
            <div class="empty-state">
                <p>Belum ada produk di kategori ini.</p>
                @if($category !== null)
                    <a class="landing-button landing-button--terra" href="{{ route('catalog') }}">Lihat Semua Produk</a>
                @endif
            </div>
        @else
            <div class="product-grid">
                @foreach($products as $product)
                    <x-product-card :product="$product" :show-price="true" :show-buy="true" />
                @endforeach
            </div>
            @if($products->contains('sample', true))
                <p class="demo-note">Produk yang ditandai sebagai contoh bisa memiliki tarif atau opsi yang berbeda setelah dikonfirmasi.</p>
            @endif
        @endif
    </section>
@endsection
