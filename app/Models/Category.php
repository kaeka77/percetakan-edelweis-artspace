<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $primaryKey = 'slug';

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = ['slug', 'name', 'detail', 'icon'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category', 'slug');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class, 'category', 'slug');
    }

    public static function navigation(): array
    {
        return self::orderBy('name')->get()->keyBy('slug')->toArray();
    }
}
