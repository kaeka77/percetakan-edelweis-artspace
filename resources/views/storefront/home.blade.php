@extends('storefront.layout')

@section('title', 'Desain Grafis, Percetakan Digital & Souvenir Custom')

@php
    $services = config('landing.services');
    $phone = $settings['whatsapp'];
    $chatUrl = \App\Models\StoreSetting::consultationUrl($phone);
    $mapUrl = $settings['maps_url'];
    $estimateCategoryLabels = [];
    foreach ($services as $slug => $service) {
        $defaultName = config('storefront.categories.'.$slug.'.name', $service['short']);
        $name = $categories[$slug]['name'] ?? $defaultName;
        $estimateCategoryLabels[$slug] = $name === $defaultName ? $service['label'] : $name;
    }
    $estimateCategoryLabels += array_column($categories, 'name', 'slug');
    $portfolioCategories = $portfolioProjects->unique('category')->pluck('categoryRecord.name', 'category')->filter();
    $heroPhotoUrl = $settings['hero_photo'] ? route('store.photo', basename($settings['hero_photo'])) : asset('media/printing-hero.webp');
    $servicePhotos = array_intersect(['percetakan', 'desain', 'sablon'], array_keys($categories));
@endphp

@push('head')
    <link rel="preload" href="{{ $heroPhotoUrl }}" as="image">
@endpush

@section('content')
    <section class="landing-hero landing-home-hero" id="beranda" aria-labelledby="hero-title">
        <img class="landing-hero-photo" src="{{ $heroPhotoUrl }}" alt="" fetchpriority="high">
        <div class="wrap">
            <div class="landing-hero-copy">
                <p class="landing-hero-label">Studio Desain &amp; Percetakan</p>
                <h1 id="hero-title">{{ $settings['hero_first'] }} <em>{{ $settings['hero_second'] }}</em></h1>
                @if($settings['hero_copy'] === config('landing.hero_copy'))
                    <p class="landing-lead">Solusi terpadu mulai dari <strong>Jasa Desain Grafis</strong> profesional, <strong>Percetakan Digital</strong> beresolusi tinggi, hingga <strong>Souvenir Custom</strong> eksklusif untuk kebutuhan bisnis, acara, maupun personal.</p>
                @else
                    <p class="landing-lead">{{ $settings['hero_copy'] }}</p>
                @endif
                <div class="landing-hero-ctas">
                    <a class="landing-button landing-button--accent" href="{{ route('catalog') }}">Jelajahi Katalog</a>
                    <a class="landing-button landing-button--hero-outline" href="#kalkulator"><x-landing-icon name="calculator" /> Hitung Estimasi</a>
                </div>
            </div>
        </div>
    </section>

    <div class="wrap landing-discovery">
        <nav class="landing-quick-links" aria-label="Kategori populer">
            @foreach($services as $key => $service)
                @if(isset($categories[$key]))
                    <a class="landing-quick-category" href="{{ route('catalog', ['kategori' => $key]) }}">
                        <span class="landing-quick-icon"><x-landing-icon :name="$service['icon']" /></span>
                        <span>{{ $categories[$key]['name'] }}</span>
                    </a>
                @endif
            @endforeach
            <a class="landing-button landing-button--accent" href="{{ route('catalog') }}">Semua Produk</a>
        </nav>
        <dl class="landing-stats" data-scroll-reveal>
            <div><dt>{{ $estimateProducts->count() }}</dt><dd>Produk dan jasa</dd></div>
            <div><dt>{{ count($categories) }}</dt><dd>Kategori layanan</dd></div>
            <div><dt>{{ $portfolioProjects->count() }}</dt><dd>Karya di portofolio</dd></div>
        </dl>
    </div>

    <section class="landing-section landing-services" id="layanan">
        <div class="wrap landing-services-grid">
            <div class="landing-section-heading landing-section-heading--left" data-scroll-reveal>
                <span class="landing-kicker">Layanan Edelweis</span>
                <h2>Desain, cetak, dan suvenir custom</h2>
                <p>Pilih layanan untuk melihat pilihan bahan, jenis pekerjaan, dan estimasinya.</p>
            </div>
            @if($servicePhotos)
                <div class="landing-service-mosaic" data-scroll-reveal>
                    @foreach($servicePhotos as $category)
                        <a class="landing-service-tile" href="{{ route('catalog', ['kategori' => $category]) }}">
                            <x-service-photo :kind="$category" />
                            <span>{{ $categories[$category]['name'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="landing-service-list" data-scroll-reveal>
                @foreach($services as $key => $service)
                    <details>
                        <summary>
                            <span class="landing-service-icon landing-service-icon--{{ $key }}"><x-landing-icon :name="$service['service_icon']" /></span>
                            <span>{{ $estimateCategoryLabels[$key] }}</span>
                        </summary>
                        <div class="landing-service-detail">
                            <p>{{ $service['body'] }}</p>
                            <ul>@foreach($service['details'] as $detail)<li>{{ $detail }}</li>@endforeach</ul>
                            <a class="landing-button landing-button--sand" href="#kalkulator" data-estimate-category="{{ $key }}">{{ $service['cta'] }}</a>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    @include('storefront.landing-products')

    @include('storefront.landing-estimate')

    <section class="landing-section landing-section--sand" id="portofolio">
        <div class="wrap">
            <div class="landing-section-heading" data-scroll-reveal><span class="landing-kicker">Karya Terbaru</span><h2>Galeri Portofolio Edelweis</h2></div>
            <div class="landing-filters" aria-label="Filter portofolio" hidden>
                <button type="button" class="landing-button landing-button--small" data-portfolio-filter="all" aria-pressed="true">Semua Karya</button>
                @foreach($portfolioCategories as $key => $categoryLabel)
                    <button type="button" class="landing-button landing-button--small" data-portfolio-filter="{{ $key }}" aria-pressed="false">{{ $categoryLabel }}</button>
                @endforeach
            </div>
            <div class="landing-portfolio-grid">
                @forelse($portfolioProjects as $project)
                    <article class="landing-portfolio-card" data-portfolio-category="{{ $project->category }}" data-scroll-reveal>
                        @if($project->photo)
                            <img class="landing-portfolio-photo" src="{{ route('store.photo', basename($project->photo)) }}" alt="{{ $project->title }}" loading="lazy" decoding="async">
                        @else
                            <div class="landing-portfolio-art landing-portfolio-art--{{ $project->tone }}">
                                <x-landing-icon :name="$project->icon" />
                                <strong>{{ $project->cover_title ?: $project->title }}</strong>
                                @if($project->cover_caption)<span>{{ $project->cover_caption }}</span>@endif
                            </div>
                        @endif
                        <div class="landing-portfolio-caption"><span class="landing-tag">{{ $portfolioCategories[$project->category] ?? $project->category }}</span><h3>{{ $project->title }}</h3><p>{{ $project->description }}</p></div>
                    </article>
                @empty
                    <p>Belum ada karya portofolio yang ditampilkan.</p>
                @endforelse
            </div>

            <div id="studio">
                @if($settings['portfolio_photo'])
                    <div class="landing-extra-work" data-scroll-reveal>
                        <img src="{{ route('store.photo', basename($settings['portfolio_photo'])) }}" alt="Portofolio Edelweis Artspace" loading="lazy">
                        <div><h3>{{ $settings['portfolio_title'] }}</h3><p>{{ $settings['portfolio_copy'] }}</p></div>
                    </div>
                @endif
            </div>

        </div>
    </section>

    <section class="landing-section" id="alur">
        <div class="wrap" id="cara-pesan">
            <div class="landing-section-heading" data-scroll-reveal><span class="landing-kicker">Praktis &amp; Transparan</span><h2>4 Langkah Pemesanan di Edelweis</h2></div>
            <ol class="landing-steps">
                @foreach(config('landing.steps') as [$title, $description])
                    <li data-scroll-reveal><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p></li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="landing-section landing-section--sand" aria-labelledby="testimonial-title">
        <div class="wrap" data-scroll-reveal>
            <div class="landing-section-heading landing-section-heading--left"><span class="landing-kicker">Kata Pelanggan</span><h2 id="testimonial-title">Dipercaya UMKM, Event &amp; Perusahaan</h2></div>
            <div class="landing-testimonials">
                <figure><span class="landing-stars" aria-label="5 dari 5 bintang">★★★★★</span><blockquote>Desain logo dan stiker kemasan dikerjakan rapi, dengan hasil cetak yang cerah.</blockquote><figcaption>— Nabila Putri, Owner Kedai Matcha</figcaption></figure>
                <figure><span class="landing-stars" aria-label="5 dari 5 bintang">★★★★★</span><blockquote>Pesanan tumbler dan lanyard untuk acara kampus selesai lebih cepat dari tenggat.</blockquote><figcaption>— Rizky Ramadhan, Ketua Panitia Seminar</figcaption></figure>
            </div>
        </div>
    </section>

    <section class="landing-section landing-faq" id="faq" aria-labelledby="faq-title">
        <div class="wrap landing-faq-inner">
            <div class="landing-section-heading" data-scroll-reveal>
                <span class="landing-kicker">FAQ</span>
                <h2 id="faq-title">Pertanyaan yang Sering Diajukan</h2>
            </div>
            <div class="landing-faq-list" data-scroll-reveal>
                @forelse($faqs as $question)
                    <details name="landing-faq" @if($loop->first) open @endif>
                        <summary>{{ $question->question }}<span class="landing-faq-toggle" aria-hidden="true"></span></summary>
                        <div class="landing-faq-answer"><p>{{ $question->answer }}</p></div>
                    </details>
                @empty
                    <p>Hubungi admin jika ada pertanyaan tentang pemesanan.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="landing-section" id="lokasi">
        <div class="wrap landing-location-grid">
            <div data-scroll-reveal>
                <div class="landing-section-heading landing-section-heading--left"><span class="landing-kicker">Kunjungi Studio Kami</span><h2>Hubungi &amp; Temukan Edelweis Artspace</h2><p>Lihat sampel bahan, stiker, dan souvenir custom di workshop, atau hubungi kami melalui kanal berikut.</p></div>
                <div class="landing-contact-list">
                    @if($chatUrl)<a href="{{ $chatUrl }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="whatsapp" /><span><strong>WhatsApp Resmi</strong><small>+{{ $phone }}</small></span></a>@endif
                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="pin" /><span><strong>Alamat Workshop / Studio</strong><small>{{ $settings['contact'] ?: 'Buka rute di Google Maps' }}</small></span></a>
                    @if($settings['instagram'])<a href="{{ $settings['instagram'] }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="instagram" /><span><strong>Instagram</strong><small>{{ '@edelweis_artspace' }}</small></span></a>@endif
                    <a href="{{ $settings['tiktok_url'] }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="tiktok" /><span><strong>TikTok</strong><small>{{ '@edelweis_artspace' }}</small></span></a>
                </div>
                @if($settings['opening_hours'])<p class="landing-hours"><strong>Jam Operasional:</strong> {{ $settings['opening_hours'] }}</p>@endif
            </div>
            <div class="landing-location-card" data-scroll-reveal><span class="landing-tag"><x-landing-icon name="pin" /> Titik Lokasi Studio</span><h3>Edelweis Artspace Studio &amp; Print</h3><p>Buka Google Maps untuk melihat rute menuju workshop Edelweis Artspace.</p><div class="landing-location-label"><x-landing-icon name="store" /><div><strong>Edelweis Artspace</strong><p>Desain Grafis · Digital Printing · Souvenir</p></div></div><a class="landing-button landing-button--terra" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="directions" /> Navigasi Google Maps Sekarang</a></div>
        </div>
    </section>

    <section class="landing-section landing-order-section" aria-labelledby="order-title">
        <div class="wrap">
            <div class="landing-order-panel" data-scroll-reveal>
                <x-service-photo kind="desain" />
                <div class="landing-order-copy">
                    <h2 id="order-title">Siap pesan desain atau cetak?</h2>
                    <p>Pilih produk dan isi spesifikasinya. Lanjutkan untuk konfirmasi harga dan produksi lewat WhatsApp.</p>
                    <div class="landing-hero-ctas">
                        <a class="landing-button landing-button--accent" href="{{ route('catalog') }}">Buka Katalog</a>
                        @if($chatUrl)
                            <a class="landing-button landing-button--hero-outline" href="{{ $chatUrl }}" target="_blank" rel="noopener noreferrer"><x-landing-icon name="whatsapp" /> Chat Admin</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('landing.js') }}" defer></script>
@endpush
