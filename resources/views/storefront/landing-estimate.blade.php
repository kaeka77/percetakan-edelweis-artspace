@php
    $estimateItems = $estimateProducts->sortBy(fn ($product) => $product->slug === 'stiker-label-a3' ? -1 : ($product->bulk_discount || $product->unit === 'unit' ? 0 : 1))->values();
    $selectedProduct = $estimateItems->firstWhere('slug', old('product'))
        ?? $estimateItems->firstWhere('slug', 'stiker-label-a3')
        ?? $estimateItems->first();
    $selectedCategory = $selectedProduct?->category ?? 'percetakan';
    $quantity = is_scalar(old('quantity')) ? old('quantity') : max(10, $selectedProduct?->minimum_quantity ?? 1);
    $clientEstimateData = ['products' => $estimateItems, 'selected' => $selectedProduct?->slug, 'specs' => old('specs', [])];
@endphp
<section class="landing-section" id="kalkulator">
    <div class="wrap landing-estimator">
        <div class="landing-estimator-main" data-scroll-reveal>
            <div class="landing-estimator-top">
                <span class="landing-tag">Simulasi Otomatis</span>
                <span class="landing-tag landing-tag--green">Diskon otomatis grosir</span>
            </div>
            <h2>Kalkulator Estimasi &amp; Form Order</h2>
            @include('storefront.form-errors')
            <form action="{{ route('estimate.store') }}" method="post" class="landing-estimate-form">
                @csrf
                <div class="field-grid">
                    <label class="field"><span>Nama Anda / Brand *</span><input name="name" autocomplete="name" maxlength="80" value="{{ is_string(old('name')) ? old('name') : '' }}" placeholder="Contoh: Budi / Kopi Senja" required></label>
                    <label class="field"><span>Nomor WhatsApp *</span><input type="tel" name="whatsapp" autocomplete="tel" maxlength="24" value="{{ is_string(old('whatsapp')) ? old('whatsapp') : '' }}" placeholder="Contoh: 081234567890" required></label>
                    <label class="field"><span>Kategori Layanan</span><select id="estimate-category">@foreach($estimateCategoryLabels as $slug => $label)<option value="{{ $slug }}" @selected($selectedCategory === $slug)>{{ $label }}</option>@endforeach</select></label>
                    <label class="field"><span>Pilih Produk / Paket</span><select id="estimate-product" name="product" required>
                        @foreach($estimateItems as $option)
                            <option value="{{ $option->slug }}" @selected($selectedProduct?->slug === $option->slug)>{{ $option->name }} ({{ $option->priceLabel() }})</option>
                        @endforeach
                    </select></label>
                    <label class="field"><span>Jumlah (Qty / Lembar / Paket)</span><input id="estimate-quantity" type="number" name="quantity" min="{{ $selectedProduct?->minimum_quantity ?? 1 }}" max="10000" step="1" value="{{ $quantity }}" required></label>
                    <label class="field"><span>Status File Desain</span><select name="design_requested" id="estimate-design">
                        <option value="0">Sudah Punya File Siap Cetak (+Rp 0)</option>
                        @if($selectedProduct?->design_fee)<option value="1" @selected(old('design_requested') === '1')>Minta Dibuatkan Desain (+Rp {{ number_format($selectedProduct->design_fee, 0, ',', '.') }})</option>@endif
                    </select></label>
                </div>
                <div class="field-grid" id="estimate-specs" hidden></div>
                <label class="field"><span>Catatan Spesifikasi / Link Google Drive File</span><textarea id="estimate-note" name="note" rows="3" maxlength="300" placeholder="Tuliskan ukuran, bahan, warna, atau tempel link file desain Anda…">{{ is_string(old('note')) ? old('note') : '' }}</textarea></label>
                <div class="landing-estimate-actions">
                    <button class="landing-button landing-button--green" type="submit" id="estimate-submit" @disabled(!$selectedProduct)><x-landing-icon name="whatsapp" /> Kirim Pesanan &amp; Chat WhatsApp</button>
                    <a class="landing-button landing-button--sand" href="{{ route('catalog') }}">Lihat Katalog</a>
                </div>
            </form>
        </div>
        <aside class="landing-estimate-summary" aria-labelledby="estimate-summary-title" data-scroll-reveal>
            <x-landing-icon name="receipt" class="landing-receipt-icon" />
            <span class="landing-tag">Ringkasan Estimasi</span>
            <h3 id="estimate-summary-title">Rincian Biaya</h3>
            <dl class="landing-summary-list">
                <div><dt>Kategori:</dt><dd id="estimate-summary-category">{{ $estimateCategoryLabels[$selectedCategory] ?? '—' }}</dd></div>
                <div><dt>Item Pilihan:</dt><dd id="estimate-summary-product">{{ $selectedProduct?->name ?? '—' }}</dd></div>
                <div><dt>Harga Satuan:</dt><dd id="estimate-summary-rate">{{ $selectedProduct?->priceLabel() ?? '—' }}</dd></div>
                <div><dt>Jumlah Order:</dt><dd id="estimate-summary-qty">{{ $quantity }} unit</dd></div>
                <div><dt>Biaya Jasa Desain:</dt><dd id="estimate-summary-design">Rp 0</dd></div>
                <div><dt>Diskon Grosir:</dt><dd id="estimate-summary-discount">- Rp 0 (0%)</dd></div>
            </dl>
            <div class="landing-summary-total"><span>Total Estimasi</span><strong id="estimate-summary-total" aria-live="polite">{{ $selectedProduct?->unit === 'unit' && is_numeric($quantity) ? 'Rp '.number_format($selectedProduct->rate * (int) $quantity, 0, ',', '.') : '—' }}</strong></div>
            <p class="landing-summary-note">*Harga estimasi dapat menyesuaikan ukuran khusus atau finishing saat konsultasi dengan admin.</p>
            <div class="landing-discount"><strong><x-landing-icon name="tag" /> Info Diskon Otomatis</strong><p>• Pembelian ≥ 20 unit: <b>Diskon 10%</b><br>• Pembelian ≥ 50 unit: <b>Diskon 15%</b></p><small>Berlaku pada produk bertanda diskon grosir.</small></div>
        </aside>
    </div>
    <script type="application/json" id="estimate-data">@json($clientEstimateData)</script>
</section>
