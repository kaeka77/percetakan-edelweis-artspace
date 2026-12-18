<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StoreSetting extends Model
{
    public $timestamps = false;

    protected $fillable = ['id', 'values'];

    protected function casts(): array
    {
        return ['values' => 'array'];
    }

    public static function updateValues(array $values): array
    {
        self::firstOrCreate(['id' => 1], ['values' => []]);

        return DB::transaction(function () use ($values) {
            $settings = self::query()->lockForUpdate()->findOrFail(1);
            $previous = $settings->values;
            $settings->update(['values' => array_replace($previous, $values)]);

            return $previous;
        }, 3);
    }

    public static function current(): array
    {
        $saved = self::find(1)?->values ?? [];
        if (($saved['hero_first'] ?? null) === 'Ide kreatif,' && ($saved['hero_second'] ?? null) === 'jadi nyata.') {
            unset($saved['hero_first'], $saved['hero_second']);
        }
        if (($saved['hero_copy'] ?? null) === 'Dari banner acara dan kaos komunitas hingga desain untuk usahamu. Pilih layanan, tentukan detailnya, lalu lanjutkan lewat WhatsApp.') {
            unset($saved['hero_copy']);
        }

        return $saved + [
            'whatsapp' => config('storefront.whatsapp'),
            'instagram' => config('storefront.instagram'),
            'contact' => null,
            'maps_url' => config('landing.maps'),
            'tiktok_url' => config('landing.tiktok'),
            'opening_hours' => 'Senin – Sabtu · 08.00 – 20.00 WIB',
            'promo_text' => config('landing.promo'),
            'hero_first' => 'Wujudkan Identitas Visual &',
            'hero_second' => 'Cetakan Presisi',
            'hero_photo' => null,
            'hero_copy' => config('landing.hero_copy'),
            'portfolio_title' => 'Dari konsep sampai cetak.',
            'portfolio_copy' => 'Sudah punya file yang siap dicetak, atau masih perlu bantuan menyiapkan desain? Pilih layanan sesuai kebutuhan dan ceritakan idemu di detail pesanan.',
            'portfolio_photo' => null,

        ];
    }

    public static function consultationUrl(mixed $phone): ?string
    {
        return is_string($phone) && preg_match('/^[1-9][0-9]{7,14}$/D', $phone)
            ? 'https://wa.me/'.$phone.'?text='.rawurlencode('Halo Edelweis Artspace, saya ingin konsultasi terkait desain atau cetak.')
            : null;
    }
}
