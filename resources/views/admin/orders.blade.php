@extends('admin.layout')
@section('title', $history ? 'Riwayat Pesanan' : 'Pesanan Aktif')
@section('content')
    @php($listUrl = route($history ? 'admin.orders.history' : 'admin.orders'))
    <div class="admin-heading">
        <h1 id="orders-title">{{ $history ? 'Riwayat Pesanan' : 'Pesanan Aktif' }}</h1>
        <p>{{ $history ? 'Pesanan yang sudah selesai atau dibatalkan.' : 'Cari kode dari chat WhatsApp atau pilih status.' }}</p>
    </div>
    <nav class="admin-order-tabs" aria-label="Daftar pesanan">
        <a href="{{ route('admin.orders') }}" @unless($history) aria-current="page" @endunless>Pesanan Aktif</a>
        <a href="{{ route('admin.orders.history') }}" @if($history) aria-current="page" @endif>Riwayat Pesanan</a>
    </nav>
    <form class="admin-filters" method="get" action="{{ $listUrl }}">
        <label class="field"><span>Kode pesanan</span><input name="kode" value="{{ $filters['kode'] ?? '' }}" maxlength="40"></label>
        <label class="field"><span>Status</span><select name="status">
            <option value="">Semua status</option>
            @foreach($statuses as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? null) === $key)>{{ $label }}</option>@endforeach
        </select></label>
        <button class="button">Terapkan</button>
        @if(array_filter($filters))<a class="button button-outline" href="{{ $listUrl }}">Reset</a>@endif
    </form>
    <section class="admin-card">@include('admin.order-table')</section>
    {{ $orders->links('admin.pagination') }}
@endsection
