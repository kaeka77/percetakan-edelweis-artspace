@props(['action', 'active', 'label'])

<form method="post" action="{{ $action }}">
    @csrf @method('PATCH')
    <input type="hidden" name="active" value="{{ $active ? 0 : 1 }}">
    <button class="button button-outline admin-button-small" type="submit" aria-label="{{ $active ? 'Arsipkan' : 'Aktifkan' }} {{ $label }}">{{ $active ? 'Arsipkan' : 'Aktifkan' }}</button>
</form>
