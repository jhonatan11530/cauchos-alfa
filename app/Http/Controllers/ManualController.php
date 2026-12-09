<?php

namespace App\Http\Controllers;

use App\Models\Manual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManualController extends Controller
{
    /**
     * Display active manuals for any authenticated end user (site layout).
     */
    public function publicIndex(Request $request): View
    {
        return view('site.manuals.index', $this->activeManualsViewData($request));
    }

    /**
     * Display active manuals inside the admin panel layout.
     */
    public function adminBrowse(Request $request): View
    {
        return view('admin.manuals.browse', $this->activeManualsViewData($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function activeManualsViewData(Request $request): array
    {
        $search = trim((string) $request->input('q', ''));
        $selectedCategory = trim((string) $request->input('category', ''));

        $manuals = Manual::active()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('category', 'like', $term));
            })
            ->when($selectedCategory !== '', fn ($q) => $q->where('category', $selectedCategory))
            ->ordered()
            ->get();

        $categories = Manual::active()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return [
            'manuals' => $manuals,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
        ];
    }

    /**
     * Stream a manual PDF inline in the browser for authenticated users.
     */
    public function view(Manual $manual): BinaryFileResponse
    {
        $this->ensureAccessible($manual);

        $disk = Storage::disk('local');
        $filename = $this->safePdfFilename($manual);

        return response()->file($disk->path($manual->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * Force download a manual PDF for authenticated users.
     */
    public function download(Manual $manual): StreamedResponse
    {
        $this->ensureAccessible($manual);

        return Storage::disk('local')->download(
            $manual->file_path,
            $this->safePdfFilename($manual),
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Admin: list all manuals.
     */
    public function index(Request $request): View
    {
        $manuals = Manual::with('creator')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.trim((string) $request->input('q')).'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)
                    ->orWhere('category', 'like', $term));
            })
            ->ordered()
            ->paginate(10)
            ->withQueryString();

        return view('admin.manuals.index', compact('manuals'));
    }

    /**
     * Admin: show create manual form.
     */
    public function create(): View
    {
        return view('admin.manuals.form', [
            'manual' => new Manual(['is_active' => true, 'sort_order' => 0]),
        ]);
    }

    /**
     * Admin: store a new manual with its PDF in private storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request, true);
        $file = $request->file('file');

        $data['file_path'] = Storage::disk('local')->putFile('manuals', $file);
        $data['original_filename'] = $file->getClientOriginalName();
        $data['file_size'] = $file->getSize();
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['created_by'] = $request->user()?->id;

        Manual::create($data);

        return redirect()->route('manuales.index')->with('success', 'Manual creado correctamente.');
    }

    /**
     * Admin: show edit manual form.
     */
    public function edit(Manual $manual): View
    {
        return view('admin.manuals.form', compact('manual'));
    }

    /**
     * Admin: update manual metadata and optionally replace its PDF.
     */
    public function update(Request $request, Manual $manual): RedirectResponse
    {
        $data = $this->validatedData($request, false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('file')) {
            $oldPath = $manual->file_path;
            $file = $request->file('file');
            $data['file_path'] = Storage::disk('local')->putFile('manuals', $file);
            $data['original_filename'] = $file->getClientOriginalName();
            $data['file_size'] = $file->getSize();

            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $manual->update($data);

        return redirect()->route('manuales.index')->with('success', 'Manual actualizado correctamente.');
    }

    /**
     * Admin: toggle active status of a manual.
     */
    public function destroy(Manual $manual): RedirectResponse
    {
        $manual->update(['is_active' => ! $manual->is_active]);

        return back()->with('success', 'Estado del manual actualizado.');
    }

    /**
     * Admin: permanently delete a manual and its stored PDF.
     */
    public function forceDelete(Manual $manual): RedirectResponse
    {
        if ($manual->file_path && Storage::disk('local')->exists($manual->file_path)) {
            Storage::disk('local')->delete($manual->file_path);
        }

        $manual->delete();

        return redirect()->route('manuales.index')->with('success', 'Manual eliminado permanentemente.');
    }

    private function validatedData(Request $request, bool $isCreating): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'file' => [$isCreating ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:20480'],
        ]);
    }

    private function ensureAccessible(Manual $manual): void
    {
        $isAdmin = auth()->user()?->isAdmin() ?? false;
        if (! $manual->is_active && ! $isAdmin) {
            abort(404);
        }

        if (! $manual->file_path || ! Storage::disk('local')->exists($manual->file_path)) {
            abort(404, 'El archivo del manual no está disponible.');
        }
    }

    private function safePdfFilename(Manual $manual): string
    {
        $name = $manual->original_filename ?: ('manual-'.$manual->id.'.pdf');

        return str_replace(['"', "\r", "\n"], '', $name);
    }
}
