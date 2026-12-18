<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') · Edelweis Artspace</title>
    <link rel="stylesheet" href="{{ asset('storefront.css') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body class="admin">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    @if(auth()->user()?->is_admin)
        <div class="admin-layout">
            <aside class="admin-sidebar">
                @include('admin.brand')
                <nav class="admin-nav" aria-label="Navigasi admin">
                    @foreach(['dashboard' => ['Ringkasan', 'grid'], 'orders' => ['Pesanan', 'list'], 'products' => ['Katalog', 'box'], 'landing' => ['Konten Beranda', 'grid'], 'settings' => ['Pengaturan', 'list'], 'profile' => ['Profil', 'person']] as $route => [$label, $icon])
                        <a href="{{ route('admin.'.$route) }}" @if(request()->routeIs('admin.'.$route, 'admin.'.$route.'.*') || ($route === 'orders' && request()->routeIs('admin.order'))) aria-current="page" @endif><i class="admin-icon admin-icon--{{ $icon }}" aria-hidden="true"></i>{{ $label }}</a>
                    @endforeach
                </nav>
            </aside>
            <div class="admin-body">
                <header class="admin-topbar">
                    <p>{{ auth()->user()->name }}</p>
                    <div class="admin-actions">
                        <a class="button button-outline" href="{{ route('home') }}">Lihat website</a>
                        <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="button button-outline">Keluar</button></form>
                    </div>
                </header>
                <main class="admin-content" id="main-content">
                    @if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
                    @include('storefront.form-errors')
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <main class="admin-login" id="main-content">@yield('content')</main>
    @endif
    @stack('scripts')
</body>
</html>
