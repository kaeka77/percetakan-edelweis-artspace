@php
    $isCatalog = request()->routeIs('catalog', 'product');
    $settings = $settings ?? \App\Models\StoreSetting::current();
    $homeAnchor = request()->routeIs('home') ? '' : route('home');
    $chatUrl = \App\Models\StoreSetting::consultationUrl($settings['whatsapp']);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Katalog percetakan, sablon, dan desain grafis Edelweis Artspace. Pilih kebutuhanmu, atur spesifikasi, lalu lanjutkan lewat WhatsApp.')">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'Percetakan, Sablon & Desain') · Edelweis Artspace</title>
    <link rel="stylesheet" href="{{ asset('storefront.css') }}">
    <link rel="stylesheet" href="{{ asset('landing.css') }}">
    @stack('head')
</head>
<body @class(['reference-home', 'reference-catalog' => $isCatalog])>
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    @include('storefront.landing-header')

    <main id="main-content">@yield('content')</main>

    @include('storefront.landing-footer')
    @stack('scripts')
</body>
</html>
