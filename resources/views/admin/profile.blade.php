@extends('admin.layout')
@section('title', 'Profil')
@section('content')
    <div class="admin-heading">
        <h1>Profil admin</h1>
        <p>Kelola nama, email login, dan kata sandi akunmu.</p>
    </div>

    <div class="admin-profile-grid">
        <section class="admin-card admin-form" aria-labelledby="profile-title">
            <h2 id="profile-title">Nama dan email</h2>
            <form class="admin-form-fields" method="post" action="{{ route('admin.profile.update') }}">
                @csrf @method('PUT')
                <label class="field">
                    <span>Nama</span>
                    <input name="name" autocomplete="name" maxlength="255" value="{{ is_string(old('name')) ? old('name') : $admin->name }}" required>
                </label>
                <label class="field">
                    <span>Email login</span>
                    <input type="email" name="email" autocomplete="username" maxlength="255" value="{{ is_string(old('email')) ? old('email') : $admin->email }}" required>
                </label>
                <label class="field">
                    <span>Kata sandi saat ini (untuk mengganti email)</span>
                    <input type="password" name="current_password" autocomplete="current-password" maxlength="255">
                </label>
                <button class="button">Simpan profil</button>
            </form>
        </section>

        <section class="admin-card admin-form" aria-labelledby="password-title">
            <h2 id="password-title">Ganti kata sandi</h2>
            <form class="admin-form-fields" method="post" action="{{ route('admin.profile.password') }}">
                @csrf @method('PUT')
                <label class="field">
                    <span>Kata sandi saat ini</span>
                    <input type="password" name="current_password" autocomplete="current-password" maxlength="255" required>
                </label>
                <label class="field">
                    <span>Kata sandi baru</span>
                    <input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="password-hint" required>
                    <small id="password-hint">Minimal 12 karakter.</small>
                </label>
                <label class="field">
                    <span>Ulangi kata sandi baru</span>
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required>
                </label>
                <button class="button">Simpan kata sandi</button>
            </form>
        </section>
    </div>
@endsection
