@extends('storefront.layout')

@section('title', $product->name)

@section('content')
    <div class="wrap detail-wrap">
        <nav class="breadcrumbs" aria-label="Lokasi halaman">
            <a href="{{ route('home') }}">Beranda</a><span aria-hidden="true">/</span>
            <a href="{{ route('catalog', ['kategori' => $product->category]) }}">{{ $product->categoryName() }}</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ $product->name }}</span>
        </nav>
        <div class="detail-grid">
            <figure class="detail-photo">
                <x-service-photo :kind="$product->image" :alt="$product->name" :eager="true" />
                @unless(str_starts_with($product->image, 'store-media/'))<figcaption>Foto ilustrasi produk</figcaption>@endunless
            </figure>
            <section>
                <p class="landing-kicker">{{ $product->categoryName() }}</p>
                <h1>{{ $product->name }}</h1>
                <p class="detail-description">{{ $product->description }}</p>
                <p class="detail-price">{{ $product->priceLabel() }} @if($product->sample && $product->rate !== null)<small>Tarif contoh</small>@endif</p>

                <form class="order-form" method="post" action="{{ route('basket.save', ['product' => $product->slug]) }}">
                    @csrf
                    @if($itemId)<input type="hidden" name="item_id" value="{{ $itemId }}">@endif
                    @include('storefront.form-errors')
                    <div class="field-grid">
                        @foreach($product->fields as $field)
                            @php
                                $key = $field['key'];
                                $value = old("specs.$key", $item['values'][$key] ?? '');
                            @endphp
                            <label class="field">
                                <span>{{ $field['label'] }}</span>
                                @if(($field['type'] ?? null) === 'dimension')
                                    <input type="number" name="specs[{{ $key }}]" value="{{ is_scalar($value) ? $value : '' }}" placeholder="Contoh 100" inputmode="numeric" step="1" min="1" max="10000" required>
                                @else
                                    <select name="specs[{{ $key }}]" required>
                                        <option value="" disabled @selected($value === '')>Pilih opsi</option>
                                        @foreach($field['options'] as $option)
                                            <option value="{{ $option }}" @selected($value === $option)>{{ $option }}{{ $product->unit !== 'quote' && !empty($field['option_rates'][$option]) ? ' (+Rp'.number_format($field['option_rates'][$option], 0, ',', '.').' / unit)' : '' }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </label>
                        @endforeach
                        <label class="field">
                            <span>Jumlah</span>
                            <input type="number" name="quantity" value="{{ is_scalar(old('quantity')) ? old('quantity') : ($item['quantity'] ?? $product->minimum_quantity) }}" step="1" min="{{ $product->minimum_quantity }}" max="10000" required>
                        </label>
                    </div>
                    <label class="field">
                        <span>{{ $product->category === 'desain' ? 'Brief desain' : 'Catatan (opsional)' }}</span>
                        <textarea name="note" maxlength="300" rows="3" @required($product->category === 'desain') placeholder="{{ $product->category === 'desain' ? 'Ceritakan kebutuhan desain, ukuran, atau referensi.' : 'Tambahkan detail yang perlu kami ketahui.' }}">{{ is_scalar(old('note')) ? old('note') : ($item['note'] ?? '') }}</textarea>
                    </label>
                    @if($product->design_fee)
                        <label class="check-field"><input type="checkbox" name="design_requested" value="1" @checked(old('design_requested', $item['design_requested'] ?? false))> Tambahkan jasa desain (+Rp{{ number_format($product->design_fee, 0, ',', '.') }})</label>
                    @endif
                    <input type="hidden" name="artwork" value="0">
                    <label class="check-field"><input type="checkbox" name="artwork" value="1" @checked(old('artwork', $item['artwork'] ?? false))> Saya punya file untuk dikirim lewat WhatsApp</label>
                    <button class="landing-button landing-button--dark" type="submit">{{ $itemId ? 'Simpan Perubahan' : 'Tambah ke Keranjang' }}</button>
                </form>
            </section>
        </div>
    </div>
@endsection
