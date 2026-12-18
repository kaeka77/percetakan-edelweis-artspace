@extends('admin.layout')
@section('title', 'Login admin')
@section('content')
    <div class="admin-card admin-form">
        @include('admin.brand')
        <div class="admin-heading">
            <h1>Login admin</h1>
            <p>Kelola katalog dan pesanan Edelweis Artspace.</p>
        </div>
        @include('storefront.form-errors')
        <form method="post" action="{{ route('admin.authenticate') }}" class="admin-form-fields">
            @csrf
            <label class="field"><span>Email</span><input type="email" name="email" autocomplete="username" value="{{ is_string(old('email')) ? old('email') : '' }}" required></label>
            <label class="field"><span>Kata sandi</span><input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button">Masuk</button>
        </form>
    </div>
@endsection
