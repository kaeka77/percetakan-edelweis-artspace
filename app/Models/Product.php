<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

class Product extends Model
{
    protected $fillable = [
        'slug', 'category', 'name', 'summary', 'description', 'image',
        'fields', 'rate', 'unit', 'position', 'active', 'sample', 'minimum_quantity', 'bulk_discount', 'design_fee', 'featured_on_home',
    ];

    protected function casts(): array
    {
        return ['fields' => 'array', 'rate' => 'integer', 'active' => 'boolean', 'sample' => 'boolean', 'bulk_discount' => 'boolean', 'design_fee' => 'integer', 'featured_on_home' => 'boolean'];
    }

    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category', 'slug');
    }

    public function categoryName(): string
    {
        return $this->categoryRecord?->name ?? $this->category;
    }

    public function priceLabel(): string
    {
        return match ($this->unit) {
            'area' => 'Rp'.number_format($this->rate, 0, ',', '.').' / m²',
            'unit' => 'Rp'.number_format($this->rate, 0, ',', '.').' / unit',
            default => 'Minta penawaran',
        };
    }

    public function itemRules(): array
    {
        $rules = [
            'quantity' => ['required', 'integer', 'between:'.$this->minimum_quantity.',10000'],
            'note' => [$this->category === 'desain' ? 'required' : 'nullable', 'string', 'max:300'],
            'artwork' => ['sometimes', 'boolean'],
            'design_requested' => [Rule::excludeIf(!$this->design_fee), 'sometimes', 'boolean'],
        ];

        foreach ($this->fields as $field) {
            $rules['specs.'.$field['key']] = ($field['type'] ?? null) === 'dimension'
                ? ['required', 'integer', 'between:1,10000']
                : ['required', 'string', Rule::in($field['options'])];
        }

        return $rules;
    }

    public function itemSnapshot(array $input): array
    {
        $specifications = [];
        $values = [];
        $optionCharge = 0;
        foreach ($this->fields as $field) {
            $value = $input['specs'][$field['key']];
            $value = ($field['type'] ?? null) === 'dimension' ? (int) $value : $value;
            $specifications[$field['label']] = $value;
            $values[$field['key']] = $value;
            $optionCharge += $field['option_rates'][$value] ?? 0;
        }

        $quantity = (int) $input['quantity'];
        $estimate = match ($this->unit) {
            'area' => $this->estimateArea($values['width'] * $values['height'] * $quantity) + $optionCharge * $quantity,
            'unit' => ($this->rate + $optionCharge) * $quantity,
            default => null,
        };

        $designRequested = $this->design_fee && ($input['design_requested'] ?? false);
        $discount = $this->bulk_discount && $estimate !== null
            ? intdiv($estimate * ($quantity >= 50 ? 15 : ($quantity >= 20 ? 10 : 0)), 100)
            : 0;

        if ($designRequested) {
            $specifications['Jasa desain tambahan'] = 'Ya';
        }

        $item = [
            'product_id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'image' => $this->image,
            'specs' => $specifications,
            'values' => $values,
            'quantity' => $quantity,
            'note' => $input['note'] ?? null,
            'artwork' => !$designRequested && (bool) ($input['artwork'] ?? false),
            'estimate' => $estimate === null ? null : $estimate - $discount + ($designRequested ? $this->design_fee : 0),
            'sample' => $this->sample,
        ];

        if ($designRequested) {
            $item['design_requested'] = true;
        }

        return $item;
    }

    private function estimateArea(int $squareCentimeters): int
    {
        $wholeSquareMeters = intdiv($squareCentimeters, 10000);
        $remainder = $squareCentimeters % 10000;

        return $wholeSquareMeters * $this->rate + intdiv($remainder * $this->rate + 9999, 10000);
    }
}
