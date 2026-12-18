<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\PortfolioProject;
use App\Models\StoreFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    private const CUSTOMER_PHONE_RULES = ['required', 'string', 'max:24', 'regex:/^\+?[0-9](?:[ -]*[0-9]){7,14}$/D'];

    public function home(): View
    {
        $settings = StoreSetting::current();

        return view('storefront.home', [
            'categories' => Category::navigation(),
            'settings' => $settings,
            'featuredProducts' => Product::with('categoryRecord')
                ->where('active', true)->orderByDesc('featured_on_home')
                ->orderBy('position')->orderBy('id')->limit(3)->get(),
            'portfolioProjects' => PortfolioProject::with('categoryRecord')->where('active', true)->orderBy('position')->orderBy('id')->get(),
            'faqs' => StoreFaq::where('active', true)->orderBy('position')->orderBy('id')->get(),
            'estimateProducts' => Product::where('active', true)
                ->orderBy('position')->orderBy('id')
                ->get(['id', 'slug', 'name', 'category', 'fields', 'rate', 'unit', 'minimum_quantity', 'bulk_discount', 'design_fee']),
        ]);
    }

    public function estimate(Request $request): RedirectResponse
    {
        try {
            $selection = $request->validate(['product' => 'required|string|max:100']);
            $product = Product::where('active', true)->where('slug', $selection['product'])->first();

            if (!$product) {
                throw ValidationException::withMessages(['product' => 'Produk tidak tersedia. Pilih produk lain.']);
            }

            $input = $request->validate($product->itemRules() + [
                'name' => 'required|string|max:80',
                'whatsapp' => self::CUSTOMER_PHONE_RULES,
            ], [
                'name.required' => 'Isi nama atau nama brand.',
                'whatsapp.required' => 'Isi nomor WhatsApp pemesan.',
                'whatsapp.max' => 'Masukkan nomor WhatsApp yang valid.',
                'whatsapp.regex' => 'Masukkan nomor WhatsApp yang valid.',
                'note.required' => 'Tulis kebutuhan desain pada kolom catatan.',
            ]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('home').'#kalkulator');
        }

        $phone = str_replace([' ', '-'], '', $input['whatsapp']);

        $input['artwork'] = $product->category !== 'desain' && !($input['design_requested'] ?? false);
        $items = [$product->itemSnapshot($input)];
        $key = $this->checkoutKey($request, ['estimate', $items, $input['name'], $phone]);
        $order = $this->recordOrder($key, $items, $input['name'], $phone);

        return $this->receiptRedirect($request, $order);
    }

    public function catalog(Request $request): View
    {
        $categories = Category::navigation();
        $category = $request->query('kategori');
        abort_unless($category === null || (is_string($category) && isset($categories[$category])), 404);

        $products = Product::with('categoryRecord')->where('active', true)->orderBy('position')
            ->when($category, fn ($query) => $query->where('category', $category))
            ->get();

        return view('storefront.catalog', compact('categories', 'category', 'products'));
    }

    public function product(Request $request, Product $product): View
    {
        abort_unless($product->active, 404);
        $itemId = $request->query('item');
        $item = is_string($itemId) ? $request->session()->get("basket.$itemId") : null;
        abort_if($itemId !== null && ($item['product_id'] ?? null) !== $product->id, 404);

        return view('storefront.product', compact('product', 'itemId', 'item'));
    }

    public function saveItem(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->active, 404);
        $labels = ['quantity' => 'jumlah', 'note' => 'catatan atau brief'];
        foreach ($product->fields as $field) {
            $labels['specs.'.$field['key']] = $field['label'];
        }

        $input = $request->validate($product->itemRules() + ['item_id' => ['nullable', 'uuid']], [
            'required' => 'Isi kolom :attribute.',
            'integer' => 'Masukkan angka bulat untuk :attribute.',
            'between' => ':Attribute harus antara :min dan :max.',
            'in' => 'Pilih salah satu opsi yang tersedia.',
            'max' => ':Attribute maksimal :max karakter.',
        ], $labels);

        $itemId = $input['item_id'] ?? (string) Str::uuid();
        $basket = $request->session()->get('basket', []);
        abort_if(isset($input['item_id']) && ($basket[$itemId]['product_id'] ?? null) !== $product->id, 404);
        if (!isset($basket[$itemId]) && count($basket) >= 30) {
            return redirect()->route('basket')->with('notice', 'Maksimal 30 item per permintaan.');
        }

        $basket[$itemId] = $product->itemSnapshot($input);
        $request->session()->put('basket', $basket);

        return redirect()->route('basket')->with('notice', isset($input['item_id'])
            ? 'Spesifikasi pesanan diperbarui.'
            : 'Item ditambahkan ke keranjang.');
    }

    public function basket(Request $request): View
    {
        return view('storefront.basket', $this->summary($request->session()->get('basket', [])));
    }

    public function removeItem(Request $request, string $item): RedirectResponse
    {
        $basket = $request->session()->get('basket', []);
        abort_unless(isset($basket[$item]), 404);
        unset($basket[$item]);
        $request->session()->put('basket', $basket);

        return redirect()->route('basket')->with('notice', 'Item dihapus dari keranjang.');
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $items = $request->session()->get('basket', []);
        if ($items === []) {
            return redirect()->route('basket');
        }

        return view('storefront.checkout', $this->summary($items) + [
            'message' => null, 'checkoutKey' => $this->checkoutKey($request, $items),
        ]);
    }

    public function prepareMessage(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => 'required|string|max:80',
            'whatsapp' => self::CUSTOMER_PHONE_RULES,
            'checkout_key' => ['required', 'regex:/^[0-9a-f]{64}$/D'],
        ], [
            'name.required' => 'Isi nama pemesan.',
            'name.max' => 'Nama pemesan maksimal 80 karakter.',
            'whatsapp.required' => 'Isi nomor telepon pemesan.',
            'whatsapp.string' => 'Masukkan nomor telepon yang valid.',
            'whatsapp.max' => 'Masukkan nomor telepon yang valid.',
            'whatsapp.regex' => 'Masukkan nomor telepon yang valid.',
        ]);

        $phone = str_replace([' ', '-'], '', $input['whatsapp']);
        $items = $request->session()->get('basket', []);
        if (!hash_equals($this->checkoutKey($request, $items), $input['checkout_key'])) {
            return redirect()->route('checkout')->withInput()->with('notice', 'Keranjang berubah. Periksa ringkasan terbaru.');
        }

        $order = Order::where('checkout_key', $input['checkout_key'])->first();
        if (!$order) {
            if ($items === []) {
                return redirect()->route('basket');
            }

            $products = Product::whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
            $updated = $items;
            $unavailable = [];

            foreach ($items as $id => $item) {
                $product = $products->get($item['product_id']);
                if (!$product?->active) {
                    $updated[$id]['unavailable'] = true;
                    $unavailable[] = $item['name'];
                    continue;
                }

                $candidate = [
                    'specs' => $item['values'], 'quantity' => $item['quantity'],
                    'note' => $item['note'], 'artwork' => $item['artwork'],
                    'design_requested' => $item['design_requested'] ?? false,
                ];
                $validator = Validator::make($candidate, $product->itemRules());
                if ($validator->fails()) {
                    $updated[$id]['slug'] = $product->slug;
                    $unavailable[] = $item['name'];
                    continue;
                }

                $updated[$id] = $product->itemSnapshot($validator->validated());
            }

            if ($unavailable !== []) {
                $request->session()->put('basket', $updated);

                return redirect()->route('basket')->with('notice', 'Periksa atau hapus item yang berubah: '.implode(', ', $unavailable).'.');
            }

            if ($updated !== $items) {
                $request->session()->put('basket', $updated);

                return redirect()->route('checkout')->withInput()->with('notice', 'Katalog atau estimasi berubah. Periksa ringkasan terbaru sebelum melanjutkan.');
            }

            $order = $this->recordOrder($input['checkout_key'], $items, $input['name'], $phone);
        }

        if ($order->customer_whatsapp === null) {
            Order::whereKey($order->id)->whereNull('customer_whatsapp')->update(['customer_whatsapp' => $phone]);
        }

        return $this->receiptRedirect($request, $order);
    }

    private function recordOrder(string $key, array $items, string $name, string $phone): Order
    {
        return Order::firstOrCreate(['checkout_key' => $key], [
            'code' => 'EDW-'.strtoupper((string) Str::ulid()),
            'customer' => $name,
            'customer_whatsapp' => $phone,
            'status' => 'waiting',
            'items' => array_values($items),
            'subtotal' => $this->summary($items)['subtotal'],
        ]);
    }

    private function receiptRedirect(Request $request, Order $order): RedirectResponse
    {
        $request->session()->put('checkout_receipts.'.$order->code, true);

        return redirect()->route('checkout.receipt', ['code' => $order->code]);
    }

    public function receipt(Request $request, string $code): Response
    {
        abort_unless($request->session()->get('checkout_receipts.'.$code), 404);
        $order = Order::where('code', $code)->firstOrFail();
        $sections = ["Halo Edelweis Artspace, saya {$order->customer} ingin konsultasi pesanan berikut. Kode: {$order->code}"];
        if ($order->customer_whatsapp) {
            $sections[] = "Nomor telepon pemesan: {$order->customer_whatsapp}";
        }
        foreach ($order->items as $index => $item) {
            $lines = [($index + 1).". {$item['name']} (jumlah {$item['quantity']})"];
            foreach ($item['specs'] as $label => $value) {
                $lines[] = "{$label}: {$value}";
            }
            if ($item['note']) {
                $lines[] = "Catatan: {$item['note']}";
            }
            if ($item['artwork']) {
                $lines[] = 'File desain siap dilampirkan di chat.';
            }
            $lines[] = $item['estimate'] === null
                ? 'Harga: Minta penawaran.'
                : 'Estimasi: Rp'.number_format($item['estimate'], 0, ',', '.').($item['sample'] ? ' (tarif contoh)' : '');
            $sections[] = implode("\n", $lines);
        }

        $message = implode("\n\n", $sections);
        $settings = StoreSetting::current();
        $phone = $settings['whatsapp'];
        $whatsapp = null;
        $manualCopy = false;

        if (is_string($phone) && preg_match('/^[1-9][0-9]{7,14}$/D', $phone)) {
            $whatsapp = "https://wa.me/$phone?text=".rawurlencode($message);
            if (strlen($whatsapp) > 1800) {
                $whatsapp = "https://wa.me/$phone?text=".rawurlencode("Halo Edelweis Artspace, saya ingin melanjutkan pesanan {$order->code}.");
                $manualCopy = true;
            }
        }

        return response()->view('storefront.checkout', $this->summary($order->items) + compact('message', 'whatsapp', 'manualCopy', 'order', 'settings'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function checkoutKey(Request $request, array $items): string
    {
        $session = $request->session();
        if (!$session->has('checkout_secret')) {
            $session->put('checkout_secret', Str::random(40));
        }

        return hash_hmac('sha256', serialize($items), $session->get('checkout_secret'));
    }

    private function summary(array $items): array
    {
        return [
            'items' => $items,
            'subtotal' => array_sum(array_column($items, 'estimate')),
            'hasQuote' => in_array(null, array_column($items, 'estimate'), true),
            'hasEstimate' => collect($items)->contains(fn ($item) => $item['estimate'] !== null),
            'hasSample' => collect($items)->contains(fn ($item) => $item['estimate'] !== null && ($item['sample'] ?? true)),
        ];
    }
}
