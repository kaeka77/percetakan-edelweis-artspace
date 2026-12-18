@extends('admin.layout')
@section('title', $faq->exists ? 'Edit FAQ' : 'Tambah FAQ')
@section('content')
    <a class="button button-outline admin-button-small" href="{{ route('admin.landing') }}#faq">Konten Beranda</a>
    <div class="admin-heading"><h1>{{ $faq->exists ? 'Edit FAQ' : 'Tambah FAQ' }}</h1></div>
    <form class="admin-card admin-form admin-form-fields" method="post" action="{{ $faq->exists ? route('admin.landing.faq.update', $faq) : route('admin.landing.faq.store') }}">
        @csrf
        @if($faq->exists)@method('PUT')@endif
        <label class="field"><span>Pertanyaan</span><input name="question" value="{{ old('question', $faq->question) }}" maxlength="180" required></label>
        <label class="field"><span>Jawaban</span><textarea name="answer" rows="5" maxlength="1500" required>{{ old('answer', $faq->answer) }}</textarea></label>
        <label class="field"><span>Urutan tampil</span><input type="number" name="position" min="0" max="65535" required value="{{ old('position', $faq->position) }}"></label>
        <input type="hidden" name="active" value="0">
        <label class="check-field"><input type="checkbox" name="active" value="1" @checked(old('active', $faq->active))> Tampilkan di beranda</label>
        <button class="button">Simpan FAQ</button>
    </form>
@endsection
