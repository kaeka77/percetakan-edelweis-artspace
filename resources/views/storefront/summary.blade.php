<h2>Ringkasan</h2>
<div class="summary-row"><span>Jumlah item</span><strong>{{ count($items) }}</strong></div>
@if($hasEstimate)
    <div class="summary-row"><span>Subtotal estimasi</span><strong>Rp{{ number_format($subtotal, 0, ',', '.') }}</strong></div>
    <p>{{ $hasSample ? 'Subtotal mencakup tarif contoh.' : 'Subtotal berdasarkan spesifikasi saat ini.' }} Harga akhir dibahas lewat WhatsApp.</p>
@endif
@if($hasQuote)<p>{{ $hasEstimate ? 'Beberapa item masih perlu penawaran.' : 'Harga akan dibahas lewat WhatsApp.' }}</p>@endif