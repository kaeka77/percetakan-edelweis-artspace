<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class LandingCatalogSeeder extends Seeder
{
    public function run(): void
    {
        Category::firstOrCreate(['slug' => 'souvenir'], [
            'name' => 'Souvenir Custom', 'detail' => 'Merchandise untuk acara dan promosi', 'icon' => 'design',
        ]);

        $items = [
            ['desain', 'desain-feed-story', 'Desain Feed / Story Sosmed per Konten', 50000],
            ['desain', 'desain-brosur-banner-poster', 'Desain Brosur / Banner / Poster', 75000],
            ['desain', 'desain-kemasan-label', 'Desain Kemasan / Label Produk', 100000],
            ['desain', 'desain-logo-brand-identity', 'Desain Logo & Brand Identity Paket', 250000],
            ['percetakan', 'stiker-label-a3', 'Stiker Label A3+ Vinyl / Chromo + Cutting', 15000],
            ['percetakan', 'kartu-nama-box', 'Kartu Nama / Thank You Card (Box isi 100)', 35000],
            ['percetakan', 'poster-a3-art-carton', 'Poster A3+ Art Carton 260gr', 10000],
            ['percetakan', 'spanduk-banner-flexi', 'Spanduk / Banner Flexi per Meter', 25000],
            ['percetakan', 'x-banner-y-banner', 'X-Banner / Y-Banner + Tiang Lengkap', 85000],
            ['percetakan', 'buku-menu-katalog-laminasi', 'Buku Menu / Katalog Laminasi', 45000],
            ['souvenir', 'pin-gantungan-kunci', 'Pin Peniti / Gantungan Kunci Akrilik', 8000],
            ['souvenir', 'lanyard-printing', 'Lanyard ID Card Printing 2 Sisi', 18000],
            ['souvenir', 'totebag-kanvas-dtf', 'Totebag Kanvas Custom Sablon DTF', 25000],
            ['souvenir', 'mug-keramik-custom', 'Mug Keramik Custom + Box', 28000],
            ['souvenir', 'tumbler-stainless-custom', 'Tumbler Stainless Custom UV / Grafir', 45000],
            ['souvenir', 'plakat-akrilik-custom', 'Plakat Akrilik Custom Wisuda / Event', 95000],
        ];

        foreach ($items as $position => [$category, $slug, $name, $rate]) {
            $physical = $category !== 'desain';
            $details = $physical
                ? 'Tulis ukuran, bahan, atau finishing yang diperlukan. Konfirmasikan spesifikasi dan harga akhir lewat WhatsApp.'
                : 'Ceritakan kebutuhan desain, ukuran hasil akhir, serta referensi yang kamu miliki.';

            Product::firstOrCreate(['slug' => $slug], [
                'category' => $category, 'name' => $name,
                'summary' => $category === 'souvenir' ? 'Souvenir custom untuk kebutuhanmu.' : ($physical ? 'Percetakan digital sesuai spesifikasi.' : 'Jasa desain untuk kebutuhan visualmu.'),
                'description' => $details,
                'image' => match ($category) {
                    'desain' => 'desain', 'souvenir' => 'sablon', default => 'banner',
                },
                'fields' => [], 'rate' => $rate, 'unit' => 'unit', 'active' => true, 'sample' => false,
                'position' => $position + 10, 'minimum_quantity' => 1,
                'bulk_discount' => $physical, 'design_fee' => $physical ? 35000 : 0,
            ]);
        }
    }
}
