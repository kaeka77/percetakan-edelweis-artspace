<footer class="landing-footer">
    <div class="wrap">
        <div class="landing-footer-grid">
            <div>
                <a class="landing-brand" href="{{ $homeAnchor }}#beranda"><x-store-brand-logo /></a>
                <p>Studio kreatif untuk desain grafis, percetakan digital, dan souvenir custom bagi personal, UMKM, serta perusahaan.</p>
                <div class="landing-social-icons">
                    @if($chatUrl)<a href="{{ $chatUrl }}" aria-label="WhatsApp" target="_blank" rel="noopener noreferrer"><x-landing-icon name="whatsapp" /></a>@endif
                    @if($settings['instagram'])<a href="{{ $settings['instagram'] }}" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><x-landing-icon name="instagram" /></a>@endif
                    <a href="{{ $settings['tiktok_url'] }}" aria-label="TikTok" target="_blank" rel="noopener noreferrer"><x-landing-icon name="tiktok" /></a>
                    <a href="{{ $settings['maps_url'] }}" aria-label="Google Maps" target="_blank" rel="noopener noreferrer"><x-landing-icon name="pin" /></a>
                </div>
            </div>
            <div>
                <h2>Layanan Kami</h2>
                <a href="{{ route('catalog', ['kategori' => 'desain']) }}">Desain Logo &amp; Branding</a>
                <a href="{{ route('catalog', ['kategori' => 'desain']) }}">Desain Kemasan &amp; Sosial Media</a>
                <a href="{{ route('catalog', ['kategori' => 'percetakan']) }}">Cetak Stiker, Brosur &amp; Banner</a>
                <a href="{{ route('catalog', ['kategori' => 'souvenir']) }}">Tumbler, Mug &amp; Totebag Custom</a>
            </div>
            <div>
                <h2>Tautan</h2>
                <a href="{{ $homeAnchor }}#kalkulator">Kalkulator Estimasi Harga</a>
                <a href="{{ $homeAnchor }}#portofolio">Galeri Portofolio</a>
                <a href="{{ route('basket') }}">Keranjang</a>
                <a href="{{ $settings['maps_url'] }}" target="_blank" rel="noopener noreferrer">Lokasi Google Maps</a>
            </div>
        </div>
        <div class="landing-footer-bottom"><span>© {{ now()->year }} Edelweis Artspace. Hak Cipta Dilindungi.</span><span>@if($chatUrl)WhatsApp: +{{ $settings['whatsapp'] }} · @endif {{ '@edelweis_artspace' }}</span></div>
    </div>
</footer>
@if($chatUrl)
    <a class="landing-chat landing-button" href="{{ $chatUrl }}" aria-label="Chat Admin" target="_blank" rel="noopener noreferrer"><x-landing-icon name="whatsapp" /> <span class="landing-chat-label">Chat Admin</span></a>
@endif
