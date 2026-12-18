@extends('admin.layout')
@section('title', 'Konten Beranda')
@section('content')
    <div class="admin-heading">
        <h1>Konten Beranda</h1>
        <p>Kelola karya yang tampil di galeri dan pertanyaan yang muncul di FAQ.</p>
    </div>

    <section class="admin-card admin-form" id="portofolio" aria-labelledby="projects-heading">
        <div class="admin-heading-row admin-section-heading">
            <h2 id="projects-heading">Galeri Portofolio</h2>
            <a class="button" href="{{ route('admin.landing.projects.create') }}">Tambah karya</a>
        </div>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-labelledby="projects-heading">
            <table class="admin-table">
                <thead><tr><th scope="col">Karya</th><th scope="col">Kategori</th><th scope="col">Urutan</th><th scope="col">Status</th><th scope="col">Kelola</th></tr></thead>
                <tbody>
                    @forelse($projects as $project)
                        <tr>
                            <th scope="row">{{ $project->title }}</th>
                            <td>{{ $project->categoryRecord?->name }}</td>
                            <td>{{ $project->position }}</td>
                            <td>{{ $project->active ? 'Aktif' : 'Arsip' }}</td>
                            <td><div class="admin-actions">
                                <a class="button button-outline admin-button-small" href="{{ route('admin.landing.projects.edit', $project) }}" aria-label="Edit {{ $project->title }}">Edit</a>
                                <x-admin-visibility :action="route('admin.landing.projects.status', $project)" :active="$project->active" :label="$project->title" />
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada karya portofolio.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $projects->fragment('portofolio')->links('admin.pagination') }}
    </section>

    <section class="admin-card admin-form admin-content-panel" id="faq" aria-labelledby="faq-heading">
        <div class="admin-heading-row admin-section-heading">
            <h2 id="faq-heading">FAQ</h2>
            <a class="button" href="{{ route('admin.landing.faq.create') }}">Tambah FAQ</a>
        </div>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-labelledby="faq-heading">
            <table class="admin-table">
                <thead><tr><th scope="col">Pertanyaan</th><th scope="col">Urutan</th><th scope="col">Status</th><th scope="col">Kelola</th></tr></thead>
                <tbody>
                    @forelse($faqs as $question)
                        <tr>
                            <th scope="row">{{ $question->question }}</th>
                            <td>{{ $question->position }}</td>
                            <td>{{ $question->active ? 'Aktif' : 'Arsip' }}</td>
                            <td><div class="admin-actions">
                                <a class="button button-outline admin-button-small" href="{{ route('admin.landing.faq.edit', $question) }}" aria-label="Edit {{ $question->question }}">Edit</a>
                                <x-admin-visibility :action="route('admin.landing.faq.status', $question)" :active="$question->active" :label="$question->question" />
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada FAQ.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $faqs->fragment('faq')->links('admin.pagination') }}
    </section>
@endsection
