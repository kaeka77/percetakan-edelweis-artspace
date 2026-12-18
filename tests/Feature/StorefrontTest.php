<?php

namespace Tests\Feature;

use App\Models\Order;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_home_ctas_open_the_catalog_and_category_filter_only_shows_matching_services(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('catalog').'">Pesan Sekarang', false)
            ->assertSeeInOrder(['id="beranda"', 'id="layanan"', 'id="produk"', 'id="kalkulator"', 'id="portofolio"', 'id="alur"', 'id="faq"', 'id="lokasi"'], false)
            ->assertDontSee('Masuk / Daftar')
            ->assertDontSee('Member Area')
            ->assertDontSee('id="video-beranda"', false)
            ->assertSee('aria-label="Beli Banner Custom"', false)
            ->assertSee('aria-label="Beli Sablon Kaos"', false);

        $this->get(route('catalog', ['kategori' => 'sablon']))
            ->assertOk()
            ->assertSee('Sablon Kaos')
            ->assertDontSee('Banner Custom');
    }

    public function test_guest_estimate_records_confirmed_catalog_price_and_opens_whatsapp_receipt(): void
    {
        config(['storefront.whatsapp' => '6283856490322']);
        $payload = [
            'product' => 'stiker-label-a3', 'name' => 'Contoh Usaha', 'whatsapp' => '0812-3456-7890',
            'quantity' => 20, 'design_requested' => '1', 'note' => 'Stiker botol.', 'rate' => 1,
        ];
        $submitted = $this->post(route('estimate.store'), $payload)->assertSessionHasNoErrors();
        $order = Order::sole();
        $receipt = route('checkout.receipt', ['code' => $order->code]);
        $submitted->assertRedirect($receipt);
        $this->post(route('estimate.store'), $payload)->assertRedirect($receipt);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('081234567890', $order->customer_whatsapp);
        $this->assertSame(305000, $order->subtotal);
        $this->get($receipt)->assertOk()->assertSee('Rp305.000')->assertSee('Buka WhatsApp');

        $this->post(route('estimate.store'), ['product' => 'produk-tidak-tersedia'] + $payload)
            ->assertRedirect(route('home').'#kalkulator')->assertSessionHasErrors('product');
    }

    public function test_banner_and_sablon_share_one_whatsapp_preview_with_an_area_based_estimate(): void
    {
        config(['storefront.whatsapp' => null]);

        $this->post(route('basket.save', ['product' => 'banner-custom']), [
            'specs' => ['width' => 150, 'height' => 100, 'material' => 'Flexi', 'finishing' => 'Mata ayam'],
            'quantity' => 2,
            'artwork' => '1',
        ])->assertRedirect(route('basket'));

        $this->post(route('basket.save', ['product' => 'sablon-kaos']), [
            'specs' => ['size' => 'M', 'color' => 'Hitam', 'print_area' => 'Depan'],
            'quantity' => 10,
        ])->assertRedirect(route('basket'));

        $this->get(route('basket'))
            ->assertOk()
            ->assertSee('Rp105.000')
            ->assertSee('Beberapa item masih perlu penawaran.');

        $checkout = $this->get(route('checkout'))->assertOk();
        $checkout->assertSee('Nomor telepon / WhatsApp')->assertSee('type="tel" name="whatsapp"', false);
        preg_match('/name="checkout_key" value="([a-f0-9]{64})"/', $checkout->getContent(), $matches);
        $payload = ['name' => 'Contoh', 'checkout_key' => $matches[1]];
        $this->from(route('checkout'))->post(route('checkout.prepare'), $payload)
            ->assertRedirect(route('checkout'))->assertSessionHasErrors('whatsapp');
        $this->from(route('checkout'))->post(route('checkout.prepare'), $payload + ['whatsapp' => '0812-34'])
            ->assertRedirect(route('checkout'))->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseCount('orders', 0);

        $this->followingRedirects()->post(route('checkout.prepare'), $payload + ['whatsapp' => '+62 812-3456-7890'])
            ->assertOk()
            ->assertSee('1. Banner Custom (jumlah 2)')
            ->assertSee('2. Sablon Kaos (jumlah 10)')
            ->assertSee('Nomor telepon pemesan: +6281234567890')
            ->assertSee('File desain siap dilampirkan di chat.')
            ->assertSee('Nomor WhatsApp bisnis belum diatur')
            ->assertDontSee('https://wa.me/');
        $this->assertSame('+6281234567890', Order::sole()->customer_whatsapp);
    }

    public function test_invalid_dimensions_and_options_do_not_create_a_cart_item(): void
    {
        $form = route('product', ['product' => 'banner-custom']);

        $this->from($form)->post(route('basket.save', ['product' => 'banner-custom']), [
            'specs' => ['width' => 0, 'height' => 100, 'material' => 'Tidak tersedia', 'finishing' => 'Mata ayam'],
            'quantity' => 2,
        ])->assertRedirect($form)->assertSessionHasErrors(['specs.width', 'specs.material']);

        $this->get(route('basket'))->assertOk()->assertSee('Keranjang masih kosong.');
    }
}
