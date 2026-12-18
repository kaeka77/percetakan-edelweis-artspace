<section class="landing-section landing-products" id="produk" aria-labelledby="landing-products-title">
    <div class="wrap">
        <div class="landing-products-head" data-scroll-reveal>
            <div class="landing-section-heading landing-section-heading--left">
                <h2 id="landing-products-title">Katalog Produk</h2>
                <p>Pilih produk, cek harga, dan atur spesifikasinya sebelum memesan.</p>
            </div>
            <a class="landing-button landing-button--sand" href="{{ route('catalog') }}">Lihat Semua Produk</a>
        </div>

        <div class="product-grid">
            @forelse($featuredProducts as $product)
                <x-product-card :product="$product" :show-price="true" :show-buy="true" data-scroll-reveal />
            @empty
                <p>Belum ada produk yang tersedia.</p>
            @endforelse
        </div>
    </div>
</section>
