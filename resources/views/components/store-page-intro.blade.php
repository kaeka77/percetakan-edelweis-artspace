@props(['id', 'title', 'backUrl', 'backLabel', 'pageLabel', 'image' => null])

<section @class(['store-page-intro', 'store-page-intro--photo' => $image]) aria-labelledby="{{ $id }}">
    @if($image)
        <img class="landing-hero-photo" src="{{ asset($image) }}" alt="" fetchpriority="high">
    @endif
    <div class="wrap">
        <nav class="breadcrumbs" aria-label="Lokasi halaman">
            <a href="{{ $backUrl }}">{{ $backLabel }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $pageLabel }}</span>
        </nav>
        <h1 id="{{ $id }}">{{ $title }}</h1>
        <p class="landing-lead">{{ $slot }}</p>
    </div>
</section>
