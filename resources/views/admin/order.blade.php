@extends('admin.layout')
@section('title', 'Detail pesanan')
@section('content')
    @php($inHistory = in_array($order->status, \App\Models\Order::HISTORY_STATUSES, true))
    <a class="button button-outline admin-button-small" href="{{ route($inHistory ? 'admin.orders.history' : 'admin.orders') }}">{{ $inHistory ? 'Riwayat Pesanan' : 'Pesanan Aktif' }}</a>
    <div class="admin-heading">
        <h1 class="admin-order-code">{{ $order->code }}</h1>
        <p>{{ $order->customer }} · {{ $order->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
        @if($order->customer_whatsapp)<p>Nomor telepon pemesan · {{ $order->customer_whatsapp }}</p>@endif
    </div>
    <div class="admin-columns">
        <section class="admin-card admin-form">
            <h2>Rincian pesanan</h2>
            @foreach($order->items as $item)
                <article class="admin-order-item">
                    <h3>{{ $item['name'] }}</h3>
                    <dl class="spec-list">
                        @foreach($item['specs'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                        <div><dt>Jumlah</dt><dd>{{ $item['quantity'] }}</dd></div>
                        @if($item['note'])<div><dt>Catatan</dt><dd>{{ $item['note'] }}</dd></div>@endif
                        @if($item['artwork'])<div><dt>File desain</dt><dd>Siap dikirim via WhatsApp</dd></div>@endif
                        <div><dt>Estimasi</dt><dd>{{ $item['estimate'] === null ? 'Minta penawaran' : 'Rp'.number_format($item['estimate'], 0, ',', '.') }}</dd></div>
                    </dl>
                </article>
            @endforeach
            <p><strong>Subtotal estimasi</strong> Rp{{ number_format($order->subtotal, 0, ',', '.') }}</p>
        </section>
        <section class="admin-card admin-form">
            <h2>Status pesanan</h2>
            <p><span class="admin-status admin-status--{{ $order->status }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span></p>
            @if($order->nextStatuses())
                <form method="post" action="{{ route('admin.order.update', ['order' => $order->code]) }}" class="admin-form-fields">
                    @csrf @method('PATCH')
                    <label class="field"><span>Ubah status</span><select name="status" required>
                        <option value="" disabled selected>Pilih status</option>
                        @foreach($order->nextStatuses() as $status)<option value="{{ $status }}">{{ \App\Models\Order::STATUSES[$status] }}</option>@endforeach
                    </select></label>
                    <button class="button">Simpan status</button>
                </form>
            @endif
        </section>
    </div>
@endsection
