@extends('admin.layout')
@section('title', 'Pengaturan')
@section('content')
    <div class="admin-heading"><h1>Pengaturan website</h1></div>
    <form class="admin-card admin-form admin-form-fields" enctype="multipart/form-data" method="post" action="{{ route('admin.settings.update') }}">
        @csrf @method('PUT')
        <h2>Kontak bisnis</h2>
        <div class="field-grid">
            <label class="field"><span>WhatsApp (format 628…)</span><input name="whatsapp" type="tel" value="{{ old('whatsapp', $settings['whatsapp']) }}" inputmode="numeric" pattern="[1-9][0-9]{7,14}" maxlength="15"></label>
            <label class="field"><span>Instagram</span><input name="instagram" type="url" value="{{ old('instagram', $settings['instagram']) }}" maxlength="255"></label>
        </div>
        <label class="field"><span>Info kontak atau alamat</span><input name="contact" value="{{ old('contact', $settings['contact']) }}" maxlength="180"></label>
        <div class="field-grid">
            <label class="field"><span>Tautan Google Maps</span><input name="maps_url" type="url" maxlength="255" value="{{ old('maps_url', $settings['maps_url']) }}" required></label>
            <label class="field"><span>Tautan TikTok</span><input name="tiktok_url" type="url" maxlength="255" value="{{ old('tiktok_url', $settings['tiktok_url']) }}" required></label>
        </div>
        <label class="field"><span>Jam operasional</span><input name="opening_hours" value="{{ old('opening_hours', $settings['opening_hours']) }}" maxlength="120"></label>

        <h2>Beranda</h2>
        <label class="field"><span>Teks promo (kosongkan untuk menyembunyikan)</span><input name="promo_text" value="{{ old('promo_text', $settings['promo_text']) }}" maxlength="180"></label>
        <div class="field-grid">
            <label class="field"><span>Judul baris pertama</span><input name="hero_first" value="{{ old('hero_first', $settings['hero_first']) }}" required maxlength="36"></label>
            <label class="field"><span>Judul baris kedua</span><input name="hero_second" value="{{ old('hero_second', $settings['hero_second']) }}" required maxlength="36"></label>
        </div>
        <label class="field"><span>Deskripsi hero</span><textarea name="hero_copy" rows="3" required maxlength="220">{{ old('hero_copy', $settings['hero_copy']) }}</textarea></label>
        <label class="field">
            <span>Ganti foto hero (opsional)</span>
            <input type="file" name="hero_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="hero-photo-help">
            <small id="hero-photo-help">Pilih foto lebar, misalnya 16:9. JPG, PNG, atau WebP, maksimal 4 MB.</small>
        </label>
        <label class="field"><span>Judul sorotan portofolio</span><input name="portfolio_title" value="{{ old('portfolio_title', $settings['portfolio_title']) }}" required maxlength="70"></label>
        <label class="field"><span>Deskripsi sorotan portofolio</span><textarea name="portfolio_copy" rows="3" required maxlength="600">{{ old('portfolio_copy', $settings['portfolio_copy']) }}</textarea></label>
        <label class="field"><span>Ganti foto sorotan portofolio (opsional)</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <button class="button">Simpan pengaturan</button>
    </form>

@endsection
