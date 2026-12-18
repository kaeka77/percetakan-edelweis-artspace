<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioProject extends Model
{
    public const ICONS = [
        'crown' => 'Branding', 'note' => 'Stiker', 'mug' => 'Mug & tumbler',
        'book' => 'Buku', 'bag' => 'Tas', 'bullhorn' => 'Promosi',
    ];

    public const TONES = ['dark' => 'Cokelat', 'terra' => 'Terakota', 'green' => 'Hijau'];

    protected $fillable = [
        'reference_key', 'category', 'title', 'cover_title', 'cover_caption',
        'description', 'photo', 'icon', 'tone', 'position', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'position' => 'integer'];
    }

    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category', 'slug');
    }
}
