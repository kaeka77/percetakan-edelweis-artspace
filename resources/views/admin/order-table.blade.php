<div class="admin-table-scroll" tabindex="0" role="region" aria-labelledby="orders-title">
    <table class="admin-table">
        <thead><tr><th scope="col">Kode</th><th scope="col">Pelanggan</th><th scope="col">Item</th><th scope="col">Status</th></tr></thead>
        <tbody>
            @forelse($orders as $order)
                <tr>
                    <th scope="row"><a class="button button-outline admin-button-small" href="{{ route('admin.order', ['order' => $order->code]) }}">{{ $order->code }}</a></th>
                    <td>{{ $order->customer }}</td>
                    <td>{{ count($order->items) }}</td>
                    <td><span class="admin-status admin-status--{{ $order->status }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada pesanan yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
