@php
    $navigation = [
        [$homeAnchor.'#beranda', 'Beranda', request()->routeIs('home') ? 'page' : null],
        [$homeAnchor.'#layanan', 'Layanan', null],
        [route('catalog'), 'Katalog', $isCatalog ? (request()->routeIs('catalog') ? 'page' : 'location') : null],
        [$homeAnchor.'#kalkulator', 'Kalkulator', null],
        [$homeAnchor.'#portofolio', 'Portofolio', null],
        [$homeAnchor.'#alur', 'Cara Pesan', null],
        [$homeAnchor.'#faq', 'FAQ', null],
        [$homeAnchor.'#lokasi', 'Lokasi', null],
    ];
    $basketCount = count(session('basket', []));
    $basketState = request()->routeIs('basket') ? 'page' : (request()->routeIs('checkout', 'checkout.receipt') ? 'location' : null);
@endphp

@if($settings['promo_text'])
    <div class="landing-promo">
        <span>{{ $settings['promo_text'] }}</span>
        <a href="{{ $homeAnchor }}#kalkulator">Hitung Estimasi</a>
    </div>
@endif

<header class="landing-header">
    <div class="landing-header-inner">
        <a class="landing-brand" href="{{ $homeAnchor }}#beranda">
            <x-store-brand-logo />
        </a>
        <nav class="landing-nav" aria-label="Navigasi utama">
            @foreach($navigation as [$href, $label, $current])
                <a href="{{ $href }}" @if($current) aria-current="{{ $current }}" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="landing-actions">
            <a class="landing-button landing-button--sand landing-button--small landing-basket" href="{{ route('basket') }}" aria-label="Keranjang, {{ $basketCount }} item" title="Keranjang" @if($basketState) aria-current="{{ $basketState }}" @endif>
                <x-landing-icon name="bag" />
                @if($basketCount)<span class="landing-basket-count" aria-hidden="true">{{ $basketCount }}</span>@endif
            </a>
            <a class="landing-button landing-button--sand landing-button--small landing-order-link" href="{{ route('catalog') }}">Pesan Sekarang</a>
            @if($chatUrl)
                <a class="landing-button landing-button--terra landing-button--small landing-consultation" href="{{ $chatUrl }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="whatsapp" /> Konsultasi</a>
            @endif
            <details class="landing-mobile-nav">
                <summary aria-label="Buka menu"><x-landing-icon name="menu" /></summary>
                <nav aria-label="Navigasi seluler">
                    @foreach($navigation as [$href, $label, $current])
                        <a href="{{ $href }}" @if($current) aria-current="{{ $current }}" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </details>
        </div>
    </div>
</header>
