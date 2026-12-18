<a class="brand" href="{{ auth()->user()?->is_admin ? route('admin.dashboard') : route('home') }}">
    <x-store-brand-logo />
</a>
