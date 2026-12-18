<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;

use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $products = Product::with('categoryRecord')->orderBy('position')->limit(6)->get();
        $orders = Order::whereNotIn('status', Order::HISTORY_STATUSES)->latest('id')->limit(6)->get();
        $counts = Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $metrics = [
            'Produk aktif' => Product::where('active', true)->count(),
            'Menunggu chat' => $counts->get('waiting', 0),
            'Sedang diproses' => $counts->get('working', 0),
            'Selesai' => $counts->get('done', 0),
        ];

        return view('admin.dashboard', compact('products', 'orders', 'metrics'));
    }

    public function orders(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'kode' => 'nullable|string|max:40',
        ]);

        $history = $request->routeIs('admin.orders.history');
        $status = $filters['status'] ?? null;
        if ($status !== null) {
            $statusInHistory = in_array($status, Order::HISTORY_STATUSES, true);
            if ($statusInHistory !== $history) {
                return redirect()->route($statusInHistory ? 'admin.orders.history' : 'admin.orders', $filters);
            }
        }

        $statuses = array_filter(Order::STATUSES, fn ($key) => in_array($key, Order::HISTORY_STATUSES, true) === $history, ARRAY_FILTER_USE_KEY);
        $orders = Order::whereIn('status', array_keys($statuses))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['kode'] ?? null, fn ($query, $code) => $query->where('code', strtoupper($code)))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.orders', compact('orders', 'filters', 'history', 'statuses'));
    }

    public function order(Order $order): View
    {
        return view('admin.order', compact('order'));
    }

    public function updateOrder(Request $request, Order $order): RedirectResponse
    {
        $input = $request->validate(['status' => ['required', Rule::in($order->nextStatuses())]]);
        $changed = Order::whereKey($order->id)->where('status', $order->status)
            ->update(['status' => $input['status']]);

        return back()->with('notice', $changed
            ? 'Status pesanan diperbarui.'
            : 'Status sudah berubah. Periksa status terbaru.');
    }

    public function products(Request $request): View
    {
        $categories = Category::withCount(['products', 'projects'])->orderBy('name')->get();
        $category = $request->query('kategori');
        $visibility = $request->query('status');
        $search = $request->query('cari');
        $category = is_string($category) && $categories->contains('slug', $category) ? $category : '';
        $visibility = in_array($visibility, ['aktif', 'arsip'], true) ? $visibility : '';
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        $products = Product::with('categoryRecord')
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($visibility !== '', fn ($query) => $query->where('active', $visibility === 'aktif'))
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('position')->orderBy('id')->paginate(20)->withQueryString();

        return view('admin.products', compact('products', 'categories', 'category', 'visibility', 'search'));
    }

    public function productForm(?Product $product = null): View
    {
        $product ??= new Product(['active' => true, 'minimum_quantity' => 1, 'unit' => 'quote', 'position' => 0]);
        $categories = Category::orderBy('name')->get();

        return view('admin.product', compact('product', 'categories'));
    }

    public function saveProduct(Request $request, ?Product $product = null): RedirectResponse
    {
        $product ??= new Product;
        $input = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['required', 'alpha_dash:ascii', 'max:100', Rule::unique('products')->ignore($product->id)],
            'category' => 'required|exists:categories,slug',
            'summary' => 'required|string|max:255',
            'description' => 'required|string|max:3000',
            'minimum_quantity' => 'required|integer|between:1,10000',
            'position' => 'required|integer|between:0,65535',
            'unit' => 'required|in:quote,unit,area',
            'rate' => 'exclude_if:unit,quote|required|integer|between:1,100000000',
            'active' => 'sometimes|boolean',
            'sample' => 'sometimes|boolean',
            'bulk_discount' => 'sometimes|boolean',
            'design_fee' => 'nullable|integer|between:0,100000000',
            'featured_on_home' => 'sometimes|boolean',
            'definitions' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:4096',
        ]);

        $input['fields'] = $this->parseFields($input['definitions'] ?? '', $input['unit']);
        $input['rate'] ??= null;
        $input['active'] = $request->boolean('active');
        $input['sample'] = $request->boolean('sample');
        $input['bulk_discount'] = $request->boolean('bulk_discount');
        $input['design_fee'] = $input['unit'] === 'quote' ? 0 : ($input['design_fee'] ?? 0);

        $previous = $product->image;
        $input['image'] = $request->file('photo')?->store('store-media', 'local')
            ?? $previous
            ?? match ($input['category']) {
                'percetakan' => 'banner', 'sablon' => 'sablon', default => 'desain',
            };

        unset($input['definitions'], $input['photo']);
        $product->fill($input)->save();
        $this->removeReplacedPhoto($previous, $input['image']);

        return redirect()->route('admin.products')->with('notice', 'Produk disimpan.');
    }

    public function productStatus(Request $request, Product $product): RedirectResponse
    {
        $product->update($request->validate(['active' => 'required|boolean']));

        return back()->with('notice', $product->active ? 'Produk diaktifkan.' : 'Produk diarsipkan.');
    }

    public function saveCategory(Request $request, ?Category $category = null): RedirectResponse
    {
        $input = $request->validate([
            'name' => 'required|string|max:80',
            'detail' => 'required|string|max:120',
            'icon' => 'required|in:print,shirt,design',
            'slug' => $category ? 'exclude' : 'required|alpha_dash:ascii|max:80|unique:categories,slug',
        ]);

        $category ??= new Category;
        $category->fill($input)->save();

        return redirect()->route('admin.products')->with('notice', 'Kategori disimpan.');
    }

    public function deleteCategory(Category $category): RedirectResponse
    {
        if (array_key_exists($category->slug, config('landing.services'))
            || $category->products()->exists()
            || $category->projects()->exists()) {
            return back()->withErrors(['category' => 'Kategori masih digunakan. Pindahkan produk atau karya ke kategori lain terlebih dahulu.']);
        }

        try {
            $category->delete();
        } catch (QueryException $exception) {
            if (!in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                throw $exception;
            }

            return back()->withErrors(['category' => 'Kategori masih digunakan dan tidak bisa dihapus.']);
        }

        return back()->with('notice', 'Kategori dihapus.');
    }

    public function settings(): View
    {
        return view('admin.settings', ['settings' => StoreSetting::current()]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'whatsapp' => ['nullable', 'regex:/^[1-9][0-9]{7,14}$/D'],
            'instagram' => ['nullable', 'url:https', 'max:255', 'regex:~^https://(?:www\.)?instagram\.com/[^/]+/?$~i'],
            'contact' => 'nullable|string|max:180',
            'maps_url' => ['sometimes', 'required', 'url:https', 'max:255'],
            'tiktok_url' => ['sometimes', 'required', 'url:https', 'max:255'],
            'opening_hours' => 'nullable|string|max:120',
            'promo_text' => 'nullable|string|max:180',
            'hero_first' => 'required|string|max:36',
            'hero_second' => 'required|string|max:36',
            'hero_copy' => 'required|string|max:220',
            'hero_photo' => 'nullable|image|mimes:jpeg,png,webp|max:4096',
            'portfolio_title' => 'required|string|max:70',
            'portfolio_copy' => 'required|string|max:600',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:4096',
        ], ['whatsapp.regex' => 'Gunakan nomor internasional tanpa tanda plus atau spasi, misalnya 628…']);

        $uploaded = [];
        unset($input['photo'], $input['hero_photo']);

        try {
            foreach (['hero_photo' => 'hero_photo', 'portfolio_photo' => 'photo'] as $key => $field) {
                if ($photo = $request->file($field)) {
                    $path = $photo->store('store-media', 'local');
                    if ($path === false) {
                        throw ValidationException::withMessages([$field => 'Foto gagal disimpan. Coba unggah lagi.']);
                    }

                    $uploaded[$key] = $path;
                }
            }

            $previous = StoreSetting::updateValues(array_replace($input, $uploaded));
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_values($uploaded));
            throw $exception;
        }

        foreach ($uploaded as $key => $path) {
            $this->removeReplacedPhoto($previous[$key] ?? null, $path);
        }

        return back()->with('notice', 'Pengaturan website disimpan.');
    }

    private function removeReplacedPhoto(?string $previous, ?string $current): void
    {
        if ($previous !== $current && $previous && str_starts_with($previous, 'store-media/')) {
            Storage::disk('local')->delete($previous);
        }
    }

    private function parseFields(string $text, string $unit): array
    {
        $fields = [];
        $labels = [];
        foreach (preg_split('/\R/', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$key, $label, $choices] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
            $options = [];
            $rates = [];
            if ($choices !== 'angka') {
                foreach (explode(';', $choices) as $option) {
                    [$name, $rate] = array_pad(array_map('trim', explode('=', $option, 2)), 2, null);
                    if ($name === '' || in_array($name, $options, true) || ($rate !== null && !preg_match('/^[0-9]{1,8}$/D', $rate))) {
                        throw ValidationException::withMessages(['definitions' => 'Periksa nama pilihan dan biaya tambahan.']);
                    }
                    $options[] = $name;
                    if ($rate !== null) {
                        $rates[$name] = (int) $rate;
                    }
                }
            }
            if (! preg_match('/^[a-z][a-z0-9_]{0,39}$/D', $key) || isset($fields[$key]) || $label === '' || in_array($label, $labels, true)
                || mb_strlen($label) > 80 || count($options) > 25 || collect($options)->contains(fn ($option) => mb_strlen($option) > 120)
                || ($choices !== 'angka' && $options === []) || count($fields) >= 15) {
                throw ValidationException::withMessages(['definitions' => 'Periksa format spesifikasi. Kode dan label harus unik.']);
            }

            $labels[] = $label;
            $fields[$key] = ['key' => $key, 'label' => $label] + ($choices === 'angka'
                ? ['type' => 'dimension'] : ['options' => $options, 'option_rates' => $rates]);
        }

        if ($unit === 'area' && (($fields['width']['type'] ?? null) !== 'dimension' || ($fields['height']['type'] ?? null) !== 'dimension')) {
            throw ValidationException::withMessages(['definitions' => 'Tarif per m² membutuhkan spesifikasi width dan height dalam cm.']);
        }

        return array_values($fields);
    }
}
