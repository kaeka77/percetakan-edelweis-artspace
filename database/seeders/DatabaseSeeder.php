<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'slug' => 'banner-custom',
                'category' => 'percetakan',
                'name' => 'Banner Custom',
                'summary' => 'Banner untuk acara, promosi, dan kebutuhan usaha.',
                'description' => 'Tentukan ukuran banner sesuai tempat pemasangan. Pilih bahan dan finishing yang kamu inginkan, lalu tambahkan catatan jika ada kebutuhan khusus.',
                'image' => 'banner',
                'unit' => 'area',
                'rate' => 35000,
                'position' => 1,
                'fields' => [
                    ['key' => 'width', 'label' => 'Lebar (cm)', 'type' => 'dimension'],
                    ['key' => 'height', 'label' => 'Tinggi (cm)', 'type' => 'dimension'],
                    ['key' => 'material', 'label' => 'Bahan', 'options' => ['Flexi', 'Bahan lain / diskusikan']],
                    ['key' => 'finishing', 'label' => 'Finishing', 'options' => ['Mata ayam', 'Potong biasa', 'Diskusikan']],
                ],
            ],
            [
                'slug' => 'sablon-kaos',
                'category' => 'sablon',
                'name' => 'Sablon Kaos',
                'summary' => 'Kaos dengan desain untuk tim, komunitas, atau merekmu.',
                'description' => 'Pilih ukuran dan warna kaos, lalu jelaskan desain serta letak sablonnya. Tambahkan item terpisah jika kamu memesan beberapa ukuran atau warna.',
                'image' => 'sablon',
                'position' => 2,
                'fields' => [
                    ['key' => 'size', 'label' => 'Ukuran', 'options' => ['S', 'M', 'L', 'XL', 'XXL', 'Ukuran lain']],
                    ['key' => 'color', 'label' => 'Warna kaos', 'options' => ['Putih', 'Hitam', 'Warna lain / diskusikan']],
                    ['key' => 'print_area', 'label' => 'Letak sablon', 'options' => ['Depan', 'Belakang', 'Depan dan belakang']],
                ],
            ],
            [
                'slug' => 'jasa-desain-grafis',
                'category' => 'desain',
                'name' => 'Jasa Desain Grafis',
                'summary' => 'Desain untuk promosi, acara, dan identitas visual.',
                'description' => 'Pilih jenis desain dan ceritakan apa yang akan kamu buat. Tambahkan ukuran hasil akhir, teks utama, atau referensi di kolom brief jika sudah tersedia.',
                'image' => 'desain',
                'position' => 3,
                'fields' => [
                    ['key' => 'service', 'label' => 'Jenis desain', 'options' => ['Desain banner', 'Poster atau materi promosi', 'Identitas visual', 'Lainnya']],
                    ['key' => 'format', 'label' => 'Kebutuhan hasil akhir', 'options' => ['Cetak', 'Digital', 'Cetak dan digital']],
                ],
            ],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(['slug' => $product['slug']], $product + ['featured_on_home' => true]);
        }

        $this->call([LandingCatalogSeeder::class, LandingContentSeeder::class]);
    }
}