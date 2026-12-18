<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PortfolioProject;
use App\Models\StoreFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminLandingController extends Controller
{
    public function index(): View
    {
        return view('admin.landing', [
            'projects' => PortfolioProject::with('categoryRecord')->orderBy('position')->orderBy('id')->paginate(15, pageName: 'karya'),
            'faqs' => StoreFaq::orderBy('position')->orderBy('id')->paginate(15, pageName: 'faq'),
        ]);
    }

    public function projectForm(?PortfolioProject $project = null): View
    {
        return view('admin.portfolio-project', [
            'project' => $project ?? new PortfolioProject(['active' => true, 'position' => 0, 'icon' => 'crown', 'tone' => 'dark']),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function saveProject(Request $request, ?PortfolioProject $project = null): RedirectResponse
    {
        $data = $request->validate([
            'category' => 'required|exists:categories,slug',
            'title' => 'required|string|max:150',
            'cover_title' => 'nullable|string|max:120',
            'cover_caption' => 'nullable|string|max:150',
            'description' => 'required|string|max:600',
            'icon' => ['required', Rule::in(array_keys(PortfolioProject::ICONS))],
            'tone' => ['required', Rule::in(array_keys(PortfolioProject::TONES))],
            'position' => 'required|integer|between:0,65535',
            'active' => 'required|boolean',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:4096',
            'remove_photo' => 'sometimes|boolean',
        ]);

        $project ??= new PortfolioProject;
        $oldPhoto = $project->photo;
        $newPhoto = null;
        if ($request->hasFile('photo')) {
            $newPhoto = $request->file('photo')->store('store-media', 'local');
            if ($newPhoto === false) {
                throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Coba unggah lagi.']);
            }
        }

        $data['photo'] = $newPhoto ?? ($request->boolean('remove_photo') ? null : $oldPhoto);
        unset($data['remove_photo']);
        try {
            $project->fill($data)->save();
        } catch (\Throwable $exception) {
            if ($newPhoto) {
                Storage::disk('local')->delete($newPhoto);
            }
            throw $exception;
        }
        if ($oldPhoto && $oldPhoto !== $project->photo && str_starts_with($oldPhoto, 'store-media/')) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return redirect()->route('admin.landing')->with('notice', 'Karya portofolio disimpan.');
    }

    public function projectStatus(Request $request, PortfolioProject $project): RedirectResponse
    {
        $data = $request->validate(['active' => 'required|boolean']);
        $project->update($data);

        return back()->with('notice', $project->active ? 'Karya ditampilkan di beranda.' : 'Karya diarsipkan.');
    }

    public function faqForm(?StoreFaq $faq = null): View
    {
        return view('admin.store-faq', ['faq' => $faq ?? new StoreFaq(['active' => true, 'position' => 0])]);
    }

    public function saveFaq(Request $request, ?StoreFaq $faq = null): RedirectResponse
    {
        $data = $request->validate([
            'question' => 'required|string|max:180',
            'answer' => 'required|string|max:1500',
            'position' => 'required|integer|between:0,65535',
            'active' => 'required|boolean',
        ]);

        ($faq ?? new StoreFaq)->fill($data)->save();

        return redirect(route('admin.landing').'#faq')->with('notice', 'FAQ disimpan.');
    }

    public function faqStatus(Request $request, StoreFaq $faq): RedirectResponse
    {
        $data = $request->validate(['active' => 'required|boolean']);
        $faq->update($data);

        return back()->with('notice', $faq->active ? 'FAQ ditampilkan di beranda.' : 'FAQ diarsipkan.');
    }
}
