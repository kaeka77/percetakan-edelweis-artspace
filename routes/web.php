<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminLandingController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\StorefrontController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::post('/estimasi', [StorefrontController::class, 'estimate'])->name('estimate.store')->middleware('throttle:12,1')->block();
Route::get('/katalog', [StorefrontController::class, 'catalog'])->name('catalog');
Route::get('/katalog/{product:slug}', [StorefrontController::class, 'product'])->name('product');
Route::post('/katalog/{product:slug}', [StorefrontController::class, 'saveItem'])->name('basket.save')->block();
Route::get('/keranjang', [StorefrontController::class, 'basket'])->name('basket');
Route::delete('/keranjang/{item}', [StorefrontController::class, 'removeItem'])->name('basket.remove')->block();
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout')->block();
Route::post('/checkout', [StorefrontController::class, 'prepareMessage'])->name('checkout.prepare')->block();
Route::get('/checkout/{code}', [StorefrontController::class, 'receipt'])->name('checkout.receipt');
Route::get('/foto/{file}', function (string $file) {
    $disk = Storage::disk('local');
    $path = 'store-media/'.$file;
    abort_unless($disk->exists($path), 404);

    return $disk->response($path, null, [
        'Cache-Control' => 'public, max-age=86400',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('file', '[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp)')->name('store.photo');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'form'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('authenticate');

    Route::middleware([EnsureAdmin::class, 'auth.session'])->group(function () {
        Route::post('/keluar', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [AdminProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
        Route::put('/profil/kata-sandi', [AdminProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('profile.password');
        Route::get('/pesanan', [AdminController::class, 'orders'])->name('orders');
        Route::get('/pesanan/riwayat', [AdminController::class, 'orders'])->name('orders.history');
        Route::get('/pesanan/{order:code}', [AdminController::class, 'order'])->name('order');
        Route::patch('/pesanan/{order:code}', [AdminController::class, 'updateOrder'])->name('order.update');
        Route::get('/produk', [AdminController::class, 'products'])->name('products');
        Route::get('/produk/baru', [AdminController::class, 'productForm'])->name('products.create');
        Route::post('/produk', [AdminController::class, 'saveProduct'])->name('products.store');
        Route::get('/produk/{product}/edit', [AdminController::class, 'productForm'])->name('products.edit');
        Route::put('/produk/{product}', [AdminController::class, 'saveProduct'])->name('products.update');
        Route::patch('/produk/{product}/status', [AdminController::class, 'productStatus'])->name('products.status');
        Route::post('/kategori', [AdminController::class, 'saveCategory'])->name('categories.store');
        Route::put('/kategori/{category}', [AdminController::class, 'saveCategory'])->name('categories.update');
        Route::delete('/kategori/{category}', [AdminController::class, 'deleteCategory'])->name('categories.destroy');
        Route::get('/konten-beranda', [AdminLandingController::class, 'index'])->name('landing');
        Route::get('/konten-beranda/karya/baru', [AdminLandingController::class, 'projectForm'])->name('landing.projects.create');
        Route::post('/konten-beranda/karya', [AdminLandingController::class, 'saveProject'])->name('landing.projects.store');
        Route::get('/konten-beranda/karya/{project}/edit', [AdminLandingController::class, 'projectForm'])->name('landing.projects.edit');
        Route::put('/konten-beranda/karya/{project}', [AdminLandingController::class, 'saveProject'])->name('landing.projects.update');
        Route::patch('/konten-beranda/karya/{project}/status', [AdminLandingController::class, 'projectStatus'])->name('landing.projects.status');
        Route::get('/konten-beranda/faq/baru', [AdminLandingController::class, 'faqForm'])->name('landing.faq.create');
        Route::post('/konten-beranda/faq', [AdminLandingController::class, 'saveFaq'])->name('landing.faq.store');
        Route::get('/konten-beranda/faq/{faq}/edit', [AdminLandingController::class, 'faqForm'])->name('landing.faq.edit');
        Route::put('/konten-beranda/faq/{faq}', [AdminLandingController::class, 'saveFaq'])->name('landing.faq.update');
        Route::patch('/konten-beranda/faq/{faq}/status', [AdminLandingController::class, 'faqStatus'])->name('landing.faq.status');
        Route::get('/pengaturan', [AdminController::class, 'settings'])->name('settings');
        Route::put('/pengaturan', [AdminController::class, 'saveSettings'])->name('settings.update');

    });
});
