@extends('storefront.layout')

@section('title', 'Keranjang')

@section('content')
    <x-store-page-intro id="basket-title" title="Keranjang pesanan" :back-url="route('catalog')" back-label="Katalog" page-label="Keranjang">
        Periksa spesifikasi semua item sebelum melanjutkan.
    </x-store-page-intro>
    <div class="wrap store-order-content">
        @if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
        @if($items === [])
            <div class="empty-state">
                <span class="landing-service-icon"><x-landing-icon name="bag" /></span>
                <h2>Keranjang masih kosong.</h2>
                <p>Pilih layanan dan isi spesifikasinya di katalog.</p>
                <a class="landing-button landing-button--terra" href="{{ route('catalog') }}">Lihat Katalog</a>
            </div>
        @else
            <div class="basket-grid">
                <section class="basket-items" aria-labelledby="basket-items-title">
                    <div class="basket-items-heading">
                        <h2 id="basket-items-title">Item pesanan</h2>
                        <a href="{{ route('catalog') }}">Tambah layanan</a>
                    </div>
                    @foreach($items as $id => $item)
                        <article class="basket-item">
                            <x-service-photo :kind="$item['image']" />
                            <div class="basket-item-content">
                                <div class="basket-item-heading">
                                    <h3>{{ $item['name'] }}</h3>
                                    <p class="item-price">{{ $item['estimate'] === null ? 'Minta penawaran' : 'Rp'.number_format($item['estimate'], 0, ',', '.') }}</p>
                                </div>
                                <dl class="spec-list">
                                    @foreach($item['specs'] as $label => $value)
                                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                                    @endforeach
                                    <div><dt>Jumlah</dt><dd>{{ $item['quantity'] }}</dd></div>
                                    @if($item['note'])<div><dt>Catatan</dt><dd>{{ $item['note'] }}</dd></div>@endif
                                    @if($item['artwork'])<div><dt>File desain</dt><dd>Siap dikirim</dd></div>@endif
                                </dl>
                                <div class="item-actions">
                                    @if($item['unavailable'] ?? false)
                                        <span>Produk tidak tersedia</span>
                                    @else
                                        <a href="{{ route('product', ['product' => $item['slug'], 'item' => $id]) }}">Ubah spesifikasi</a>
                                    @endif
                                    <form method="post" action="{{ route('basket.remove', $id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $item['name'] }}">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </section>
                <aside class="summary-card store-order-summary" aria-label="Ringkasan pesanan">
                    @include('storefront.summary')
                    <a class="landing-button landing-button--accent" href="{{ route('checkout') }}">Lanjut ke Checkout</a>
                </aside>
            </div>
        @endif
    </div>
@endsection
