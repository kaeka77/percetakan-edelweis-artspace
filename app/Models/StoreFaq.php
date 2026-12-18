<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreFaq extends Model
{
    protected $fillable = ['reference_key', 'question', 'answer', 'position', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'position' => 'integer'];
    }
}
