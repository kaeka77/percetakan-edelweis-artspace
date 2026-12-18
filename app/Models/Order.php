<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = [
        'waiting' => 'Menunggu chat', 'chat' => 'Chat diterima',
        'working' => 'Diproses', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan',
    ];

    public const HISTORY_STATUSES = ['done', 'cancelled'];

    protected $fillable = ['code', 'checkout_key', 'customer', 'customer_whatsapp', 'status', 'items', 'subtotal'];

    protected function casts(): array
    {
        return ['items' => 'array', 'subtotal' => 'integer'];
    }

    public function nextStatuses(): array
    {
        return match ($this->status) {
            'waiting' => ['chat', 'cancelled'],
            'chat' => ['working', 'cancelled'],
            'working' => ['done', 'cancelled'],
            default => [],
        };
    }
}
