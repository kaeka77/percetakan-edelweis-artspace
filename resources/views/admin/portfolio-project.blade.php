@extends('admin.layout')
@section('title', $project->exists ? 'Edit karya' : 'Tambah karya')
@section('content')
    <a class="button button-outline admin-button-small" href="{{ route('admin.landing') }}#portofolio">Konten Beranda</a>
    <div class="admin-heading"><h1>{{ $project->exists ? 'Edit karya portofolio' : 'Tambah karya portofolio' }}</h1></div>
    <form class="admin-card admin-form admin-form-fields" enctype="multipart/form-data" method="post" action="{{ $project->exists ? route('admin.landing.projects.update', $project) : route('admin.landing.projects.store') }}">
        @csrf
        @if($project->exists)@method('PUT')@endif
        <label class="field"><span>Judul karya</span><input name="title" value="{{ old('title', $project->title) }}" maxlength="150" required></label>
        <div class="field-grid">
            <label class="field"><span>Kategori</span><select name="category" required>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected(old('category', $project->category) === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select></label>
            <label class="field"><span>Urutan tampil</span><input type="number" name="position" min="0" max="65535" required value="{{ old('position', $project->position) }}"></label>
        </div>
        <label class="field"><span>Deskripsi</span><textarea name="description" rows="4" maxlength="600" required>{{ old('description', $project->description) }}</textarea></label>
        <label class="field"><span>Foto karya (opsional, maksimal 4 MB)</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        @if($project->photo)
            <img class="admin-photo-preview" src="{{ route('store.photo', basename($project->photo)) }}" alt="Foto karya saat ini">
            <label class="check-field"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> Hapus foto dan gunakan ilustrasi</label>
        @endif
        <fieldset class="admin-illustration-fields">
            <legend>Ilustrasi saat foto kosong</legend>
            <div class="field-grid">
                <label class="field"><span>Judul ilustrasi</span><input name="cover_title" value="{{ old('cover_title', $project->cover_title) }}" maxlength="120"></label>
                <label class="field"><span>Keterangan ilustrasi</span><input name="cover_caption" value="{{ old('cover_caption', $project->cover_caption) }}" maxlength="150"></label>
                <label class="field"><span>Ikon</span><select name="icon" required>
                    @foreach(\App\Models\PortfolioProject::ICONS as $key => $value)<option value="{{ $key }}" @selected(old('icon', $project->icon) === $key)>{{ $value }}</option>@endforeach
                </select></label>
                <label class="field"><span>Warna</span><select name="tone" required>
                    @foreach(\App\Models\PortfolioProject::TONES as $key => $value)<option value="{{ $key }}" @selected(old('tone', $project->tone) === $key)>{{ $value }}</option>@endforeach
                </select></label>
            </div>
        </fieldset>
        <input type="hidden" name="active" value="0">
        <label class="check-field"><input type="checkbox" name="active" value="1" @checked(old('active', $project->active))> Tampilkan di galeri beranda</label>
        <button class="button">Simpan karya</button>
    </form>
@endsection
