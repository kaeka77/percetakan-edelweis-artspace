@extends('storefront.layout')

@section('title', 'Checkout')

@section('content')
    <x-store-page-intro id="checkout-title" :title="$message === null ? 'Siapkan pesanan' : 'Pesan WhatsApp'" :back-url="route('basket')" back-label="Keranjang" page-label="Checkout">
        {{ $message === null ? 'Isi nama dan nomor telepon pemesan untuk menyiapkan ringkasan pesanan.' : 'Periksa isi pesan sebelum melanjutkan.' }}
    </x-store-page-intro>
    <div class="wrap store-order-content basket-grid">
        @if($message === null)
            <form class="checkout-card" method="post" action="{{ route('checkout.prepare') }}">
                @csrf
                <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
                @if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
                @include('storefront.form-errors')
                <ul class="checkout-review">
                    @foreach($items as $item)
                        <li>
                            <strong>{{ $item['name'] }} × {{ $item['quantity'] }}</strong> · {{ $item['estimate'] === null ? 'Minta penawaran' : 'Rp'.number_format($item['estimate'], 0, ',', '.') }}
                            <dl class="spec-list">
                                @foreach($item['specs'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                                @if($item['note'])<div><dt>Catatan</dt><dd>{{ $item['note'] }}</dd></div>@endif
                            </dl>
                        </li>
                    @endforeach
                </ul>
                <label class="field"><span>Nama pemesan</span><input name="name" autocomplete="name" maxlength="80" value="{{ is_scalar(old('name')) ? old('name') : '' }}" required></label>
                <label class="field">
                    <span>Nomor telepon / WhatsApp</span>
                    <input type="tel" name="whatsapp" autocomplete="tel" maxlength="24" placeholder="Contoh 081234567890" value="{{ is_scalar(old('whatsapp')) ? old('whatsapp') : '' }}" required>
                </label>
                <button class="button" type="submit">Siapkan Pesan WhatsApp</button>
            </form>
        @else
            <section class="checkout-card" aria-label="Pratinjau pesan WhatsApp">
                <p class="checkout-code">Kode pesanan <strong>{{ $order->code }}</strong></p>
                @if($whatsapp === null)
                    <p class="notice">Pesanan sudah tercatat. Nomor WhatsApp bisnis belum diatur, jadi pesan belum bisa dikirim lewat website.</p>
                @elseif($manualCopy)
                    <p class="notice">Salin ringkasan di bawah, lalu tempel di WhatsApp.</p>
                @endif
                <label class="field"><span>Isi pesan</span><textarea id="whatsapp-message" rows="12" readonly>{{ $message }}</textarea></label>
                <div class="checkout-actions">
                    @if($whatsapp)<a class="button" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp <span aria-hidden="true">↗</span></a>@endif
                    <button class="button button-outline" type="button" id="copy-message" hidden>Salin Pesan</button>
                    <span id="copy-status" role="status"></span>
                </div>
                <a class="text-link basket-back" href="{{ route('basket') }}"><span aria-hidden="true">←</span> Kembali ke keranjang</a>
            </section>
            @push('scripts')
                <script src="{{ asset('checkout.js') }}" defer></script>
            @endpush
        @endif
        <aside class="summary-card store-order-summary" aria-label="Ringkasan pesanan">@include('storefront.summary')</aside>
    </div>
@endsection
