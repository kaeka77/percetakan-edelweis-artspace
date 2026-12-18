<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PortfolioProject;
use App\Models\Product;
use App\Models\StoreFaq;
use App\Models\StoreSetting;
use App\Models\User;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBackendTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_dashboard_requires_admin_and_login_rejects_regular_users(): void
    {
        $regular = User::factory()->create();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk();
        $this->from(route('admin.login'))->post(route('admin.authenticate'), [
            'email' => $regular->email, 'password' => 'password',
        ])->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->actingAs($regular)->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->post(route('admin.authenticate'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Ringkasan toko')->assertDontSee('DEMO-');
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_can_create_and_archive_catalog_products_with_uploaded_photos(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.products.create'))->assertOk();
        $this->post(route('admin.categories.store'), [
            'slug' => 'bahan-cetak', 'name' => 'Bahan Cetak', 'detail' => 'Cetak custom', 'icon' => 'print',
        ])->assertRedirect(route('admin.products'));
        $this->put(route('admin.categories.update', 'bahan-cetak'), [
            'name' => 'Layanan Cetak', 'detail' => 'Bahan cetak custom', 'icon' => 'print',
        ])->assertRedirect(route('admin.products'));
        $productData = [
            'name' => 'Label kertas', 'slug' => 'label-kertas', 'category' => 'bahan-cetak',
            'summary' => 'Label kertas custom', 'description' => 'Pilih warna kertas.',
            'minimum_quantity' => 2, 'position' => 4, 'unit' => 'unit', 'rate' => 2500,
            'active' => '1', 'definitions' => 'warna | Warna | Hijau; Putih=500',
        ];
        $this->post(route('admin.products.store'), $productData + ['photo' => UploadedFile::fake()->image('label.png')])
            ->assertRedirect(route('admin.products'));
        $product = Product::where('slug', 'label-kertas')->firstOrFail();
        Storage::disk('local')->assertExists($product->image);
        $this->get(route('store.photo', basename($product->image)))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('catalog', ['kategori' => 'bahan-cetak']))->assertOk()->assertSee('Label kertas')->assertSee('Layanan Cetak');
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Hijau; Putih=500');
        $this->post(route('basket.save', ['product' => 'label-kertas']), [
            'specs' => ['warna' => 'Putih'], 'quantity' => 2,
        ])->assertRedirect(route('basket'));
        $this->get(route('basket'))->assertOk()->assertSee('Rp6.000');

        $this->put(route('admin.products.update', $product), array_replace($productData, ['active' => '0', 'unit' => 'quote']))
            ->assertRedirect(route('admin.products'));
        $this->assertNull($product->refresh()->rate);
        $this->get(route('product', ['product' => 'label-kertas']))->assertNotFound();
    }

    public function test_checkout_reprices_then_saves_once_and_admin_tracks_the_order(): void
    {
        $this->post(route('basket.save', ['product' => 'banner-custom']), [
            'specs' => ['width' => 150, 'height' => 100, 'material' => 'Flexi', 'finishing' => 'Mata ayam'],
            'quantity' => 2,
        ])->assertRedirect(route('basket'));

        $key = $this->checkoutKey();
        Product::where('slug', 'banner-custom')->update(['rate' => 42000]);
        $this->post(route('checkout.prepare'), ['name' => 'Pengujian', 'whatsapp' => '081234567890', 'checkout_key' => $key])
            ->assertRedirect(route('checkout'));
        $this->assertDatabaseCount('orders', 0);

        $key = $this->checkoutKey('Rp126.000');
        $payload = ['name' => 'Pengujian', 'whatsapp' => '081234567890', 'checkout_key' => $key];
        $response = $this->post(route('checkout.prepare'), $payload)->assertRedirect();
        $order = Order::sole();
        $receipt = route('checkout.receipt', ['code' => $order->code]);
        $response->assertRedirect($receipt);
        $this->post(route('checkout.prepare'), $payload)->assertRedirect($receipt);
        $this->assertDatabaseCount('orders', 1);
        $this->get($receipt)->assertOk()->assertSee($order->code)->assertSee('Rp126.000');

        $this->flushSession();
        $this->get($receipt)->assertNotFound();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Product::where('slug', 'banner-custom')->update(['name' => 'Banner Baru', 'rate' => 50000]);
        $detail = route('admin.order', ['order' => $order->code]);
        $this->get($detail)->assertOk()->assertSee('Banner Custom')->assertSee('Rp126.000')->assertSee('081234567890');
        $this->get(route('admin.orders', ['kode' => $order->code, 'status' => 'waiting']))->assertOk()->assertSee($order->code);
        $this->from($detail)->patch($detail, ['status' => 'done'])->assertSessionHasErrors('status');
        foreach (['chat', 'working', 'done'] as $status) {
            $this->from($detail)->patch($detail, ['status' => $status])->assertRedirect($detail);
        }
        $this->assertSame('done', $order->refresh()->status);
    }

    public function test_terminal_orders_move_from_the_active_list_to_history(): void
    {
        $active = route('admin.orders');
        $history = route('admin.orders.history');
        $this->get($history)->assertRedirect(route('admin.login'));

        foreach (['ACTIVE' => 'waiting', 'DONE' => 'working', 'CANCELLED' => 'waiting'] as $suffix => $status) {
            Order::create([
                'code' => 'EDW-TEST-'.$suffix,
                'checkout_key' => hash('sha256', $suffix),
                'customer' => 'Pengujian',
                'status' => $status,
                'items' => [],
                'subtotal' => 0,
            ]);
        }

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($active)->assertOk()->assertSee('EDW-TEST-DONE')->assertSee('EDW-TEST-CANCELLED');
        foreach (['done', 'cancelled'] as $status) {
            $code = 'EDW-TEST-'.strtoupper($status);
            $detail = route('admin.order', ['order' => $code]);
            $this->from($detail)->patch($detail, ['status' => $status])->assertRedirect($detail);
            $this->get($detail)->assertOk()->assertSee($history);
        }

        $this->get($active)->assertOk()->assertSee('EDW-TEST-ACTIVE')
            ->assertDontSee('EDW-TEST-DONE')->assertDontSee('EDW-TEST-CANCELLED');
        $this->get($history)->assertOk()->assertSee('EDW-TEST-DONE')->assertSee('EDW-TEST-CANCELLED')
            ->assertDontSee('EDW-TEST-ACTIVE');
        $this->get(route('admin.orders.history', ['status' => 'cancelled']))
            ->assertOk()->assertSee('EDW-TEST-CANCELLED')->assertDontSee('EDW-TEST-DONE');
        $this->get(route('admin.orders', ['status' => 'done']))
            ->assertRedirect(route('admin.orders.history', ['status' => 'done']));
    }

    public function test_admin_settings_update_the_live_site_and_whatsapp_link(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('admin.settings.update'), [
            'whatsapp' => '628123456789',
            'instagram' => 'https://www.instagram.com/edelweis_artspace/',
            'contact' => 'Kontak pengujian',
            'hero_first' => 'Cetak idemu,', 'hero_second' => 'mulai di sini.', 'hero_copy' => 'Deskripsi hero.',
            'portfolio_title' => 'Portofolio cetak', 'portfolio_copy' => 'Deskripsi portofolio.',
        ])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('Cetak idemu,')->assertSee('Kontak pengujian');
        $this->post(route('basket.save', ['product' => 'sablon-kaos']), [
            'specs' => ['size' => 'M', 'color' => 'Hitam', 'print_area' => 'Depan'], 'quantity' => 3,
        ])->assertRedirect(route('basket'));
        $this->post(route('checkout.prepare'), ['name' => 'Pengujian', 'whatsapp' => '081234567890', 'checkout_key' => $this->checkoutKey()])->assertRedirect();
        $order = Order::sole();
        $this->get(route('checkout.receipt', ['code' => $order->code]))
            ->assertOk()->assertSee('https://wa.me/628123456789?text=', false)->assertSee($order->code);
    }

    public function test_admin_can_replace_the_hero_photo_without_changing_the_portfolio_image(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $settings = [
            'hero_first' => 'Cetak idemu,', 'hero_second' => 'mulai di sini.', 'hero_copy' => 'Deskripsi hero.',
            'portfolio_title' => 'Portofolio cetak', 'portfolio_copy' => 'Deskripsi portofolio.',
        ];
        $update = route('admin.settings.update');
        $this->get(route('home'))->assertOk()->assertDontSee('class="landing-hero-backdrop"', false);
        $this->get(route('admin.settings'))->assertOk()->assertSee('Ganti foto hero');
        $this->put($update, $settings + [
            'hero_photo' => UploadedFile::fake()->image('hero.jpg'),
            'photo' => UploadedFile::fake()->image('portfolio.png'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $previous = StoreSetting::current();
        $hero = route('store.photo', basename($previous['hero_photo']));
        $portfolio = route('store.photo', basename($previous['portfolio_photo']));
        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.$hero.'"', false)
            ->assertSee('src="'.$hero.'"', false)
            ->assertSee('src="'.$portfolio.'"', false)
            ->assertDontSee('/media/studio.webp', false);
        $this->get($hero)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->put($update, $settings + ['hero_photo' => UploadedFile::fake()->image('new-hero.png')])
            ->assertSessionHasNoErrors()->assertRedirect();
        $current = StoreSetting::current();
        $this->assertNotSame($previous['hero_photo'], $current['hero_photo']);
        $this->assertSame($previous['portfolio_photo'], $current['portfolio_photo']);
        Storage::disk('local')->assertMissing($previous['hero_photo']);
        Storage::disk('local')->assertExists([$current['hero_photo'], $current['portfolio_photo']]);
        $this->put($update, $settings)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($current['hero_photo'], StoreSetting::current()['hero_photo']);
    }

    public function test_admin_can_manage_landing_projects_and_faq_without_video_controls(): void
    {
        Storage::fake('local');
        $listing = route('admin.landing');
        $this->get($listing)->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($listing)->assertOk()->assertSee('Galeri Portofolio')->assertSee('Tambah FAQ');
        $this->get(route('admin.settings'))->assertOk()->assertDontSee('Video beranda')->assertSee('Tautan Google Maps');
        $this->get(route('admin.landing.projects.create'))->assertOk();
        $this->get(route('admin.landing.faq.create'))->assertOk();

        $projectData = [
            'category' => 'souvenir', 'title' => 'Karya pengujian', 'description' => 'Isi karya pengujian.',
            'icon' => 'mug', 'tone' => 'green', 'position' => 0, 'active' => '1',
        ];
        $this->post(route('admin.landing.projects.store'), $projectData + ['photo' => UploadedFile::fake()->image('karya.jpg')])
            ->assertSessionHasNoErrors()->assertRedirect($listing);
        $project = PortfolioProject::where('title', 'Karya pengujian')->firstOrFail();
        $this->get(route('admin.landing.projects.edit', $project))->assertOk()->assertSee('Karya pengujian');
        $this->put(route('admin.landing.projects.update', $project), array_replace($projectData, ['title' => 'Karya yang diperbarui']))
            ->assertSessionHasNoErrors()->assertRedirect($listing);
        $this->assertSame($project->photo, $project->fresh()->photo);

        $faqData = ['question' => 'FAQ pengujian?', 'answer' => 'Jawaban pengujian.', 'position' => 0, 'active' => '1'];
        $this->post(route('admin.landing.faq.store'), $faqData)
            ->assertSessionHasNoErrors()->assertRedirect($listing.'#faq');
        $faq = StoreFaq::where('question', $faqData['question'])->firstOrFail();
        $this->put(route('admin.landing.faq.update', $faq), array_replace($faqData, ['answer' => 'Jawaban yang diperbarui.']))
            ->assertSessionHasNoErrors()->assertRedirect($listing.'#faq');

        $this->get(route('home'))->assertOk()
            ->assertSee('Karya yang diperbarui')
            ->assertSee(route('store.photo', basename($project->photo)), false)
            ->assertSee('Jawaban yang diperbarui.')
            ->assertDontSee('<video ', false);

        $this->from($listing)->patch(route('admin.landing.projects.status', $project), ['active' => '0'])->assertRedirect($listing);
        $this->from($listing)->patch(route('admin.landing.faq.status', $faq), ['active' => '0'])->assertRedirect($listing);
        $this->get(route('home'))->assertOk()->assertDontSee('Karya yang diperbarui')->assertDontSee('FAQ pengujian?');
        $this->from($listing)->patch(route('admin.landing.projects.status', $project), ['active' => '1'])->assertRedirect($listing);
        $this->get(route('home'))->assertOk()->assertSee('Karya yang diperbarui');
    }

    public function test_catalog_admin_can_filter_archive_and_restore_products_and_remove_empty_categories(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $catalog = route('admin.products');
        $product = Product::where('slug', 'banner-custom')->firstOrFail();

        $this->from($catalog)->patch(route('admin.products.status', $product), ['active' => '0'])->assertRedirect($catalog);
        $this->get(route('admin.products', ['status' => 'arsip', 'kategori' => 'percetakan', 'cari' => 'Banner']))
            ->assertOk()->assertSee('Banner Custom')->assertSee('Pilihan beranda')->assertSee('Aktifkan Banner Custom');
        $this->get(route('product', ['product' => $product->slug]))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee('aria-label="Beli Banner Custom"', false);
        $this->from($catalog)->patch(route('admin.products.status', $product), ['active' => '1'])->assertRedirect($catalog);
        $this->get(route('home'))->assertOk()->assertSee('aria-label="Beli Banner Custom"', false);

        $this->from($catalog)->delete(route('admin.categories.destroy', 'sablon'))->assertSessionHasErrors('category');
        $this->post(route('admin.categories.store'), [
            'slug' => 'kategori-kosong', 'name' => 'Kategori Kosong', 'detail' => 'Untuk pengujian.', 'icon' => 'print',
        ])->assertRedirect($catalog);
        $this->from($catalog)->delete(route('admin.categories.destroy', 'kategori-kosong'))->assertRedirect($catalog);
        $this->assertDatabaseMissing('categories', ['slug' => 'kategori-kosong']);
    }

    private function checkoutKey(?string $price = null): string
    {
        $response = $this->get(route('checkout'))->assertOk();
        if ($price !== null) {
            $response->assertSee($price);
        }
        preg_match('/name="checkout_key" value="([a-f0-9]{64})"/', $response->getContent(), $matches);

        return $matches[1];
    }
}
