@extends('admin.layout')
@section('title', 'Ringkasan toko')
@section('content')
    <div class="admin-heading">
        <h1>Ringkasan toko</h1>
        <p>Lihat katalog dan permintaan yang masuk dari website.</p>
    </div>
    <dl class="admin-metrics" aria-label="Ringkasan toko">
        @foreach($metrics as $label => $value)
            <div class="admin-metric"><dt>{{ $label }}</dt><dd class="admin-value">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <div class="admin-columns">
        <section class="admin-card" aria-labelledby="orders-title">
            <div class="admin-card-heading"><h2 id="orders-title">Pesanan aktif terbaru</h2></div>
            @include('admin.order-table')
            <div class="admin-card-footer"><a class="button button-outline admin-button-small" href="{{ route('admin.orders') }}">Lihat pesanan aktif</a></div>
        </section>
        <section class="admin-card">
            <div class="admin-card-heading"><h2>Katalog produk</h2></div>
            <ul class="admin-products">
                @forelse($products as $product)
                    <li><a class="admin-product" href="{{ route('admin.products.edit', $product) }}">
                        <x-service-photo :kind="$product->image" />
                        <span><strong>{{ $product->name }}</strong><small>{{ $product->categoryName() }} · {{ $product->active ? 'Aktif' : 'Arsip' }}</small><small>{{ $product->priceLabel() }}</small></span>
                    </a></li>
                @empty
                    <li class="admin-empty">Belum ada produk.</li>
                @endforelse
            </ul>
            <div class="admin-card-footer"><a class="button button-outline admin-button-small" href="{{ route('admin.products') }}">Kelola katalog</a></div>
        </section>
    </div>
@endsection
