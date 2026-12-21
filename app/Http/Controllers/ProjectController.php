<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Services\DocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private DocumentStorage $storage)
    {
    }

    /**
     * Project management opens on the last project the person worked in (or the first one).
     */
    public function index(Request $request): RedirectResponse|View
    {
        $projects = $request->user()->accessibleProjectCodes();

        // No project has been assigned to this account yet.
        if ($projects === []) {
            return view('projects.none');
        }

        $code = $request->session()->get('sed.project');

        if (! in_array($code, $projects, true)) {
            $code = $projects[0];
        }

        return redirect()->route('projects.files', [$code, array_key_first(config('sed.categories'))]);
    }

    public function show(Request $request, string $code): RedirectResponse
    {
        $this->ensureProject($code);
        $this->ensureAccess($request, $code);

        return redirect()->route('projects.files', [$code, array_key_first(config('sed.categories'))]);
    }

    public function files(Request $request, string $code, string $category): View
    {
        $this->ensureProject($code);
        $this->ensureAccess($request, $code);
        $this->ensureCategory($category);

        $request->session()->put('sed.project', $code);

        $search = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['title', 'size', 'created_at'], true)
            ? $request->query('sort')
            : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $documents = Document::query()
            ->with('uploader')
            ->where('module', Document::MODULE_PROJECT)
            ->where('project_code', $code)
            ->where('category', $category)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('original_name', 'like', "%{$search}%")
                        ->orWhere('year', 'like', "%{$search}%")
                        ->orWhere('document_type', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $direction)
            ->paginate(12)
            ->withQueryString();

        return view('projects.files', [
            'code' => $code,
            'projects' => $request->user()->accessibleProjects(),
            'category' => $category,
            'categories' => config('sed.categories'),
            'documents' => $documents,
            'search' => $search,
        ]);
    }

    public function store(Request $request, string $code, string $category): RedirectResponse
    {
        $this->ensureProject($code);
        $this->ensureAccess($request, $code);
        $this->ensureCategory($category);

        // PPMP, Proposal and Reports are filed one at a time, each with its own title (a PPMP also has a year).
        // A Legal document is filed with its type: MOA, LOA or MOU.
        $isPpmp = $category === 'ppmp';
        $needsTitle = in_array($category, config('sed.titled_categories'), true);
        $isLegal = $category === 'legal';

        $request->validate([
            'title' => [$needsTitle ? 'required' : 'nullable', 'string', 'max:255'],
            'year' => [$isPpmp ? 'required' : 'nullable', 'integer', 'between:1990,2100'],
            'document_type' => [$isLegal ? 'required' : 'nullable', 'string', Rule::in(array_keys(config('sed.legal_types')))],
            'files' => ['required', 'array', 'min:1', $needsTitle ? 'max:1' : 'max:100'],
            'files.*' => [
                'file',
                'mimes:'.implode(',', config('sed.allowed_extensions')),
                'max:'.config('sed.max_upload_kilobytes'),
            ],
        ]);

        $files = $request->file('files');

        foreach ($files as $file) {
            $this->storage->store($file, array_filter([
                'module' => Document::MODULE_PROJECT,
                'project_code' => $code,
                'category' => $category,
                'title' => $needsTitle ? trim((string) $request->input('title')) : null,
                'year' => $isPpmp ? (int) $request->input('year') : null,
                'document_type' => $isLegal ? (string) $request->input('document_type') : null,
            ], fn ($value) => $value !== null));
        }

        return back()->with('status', count($files).' file(s) uploaded.');
    }

    private function ensureProject(string $code): void
    {
        abort_unless(Project::query()->where('code', $code)->exists(), 404);
    }

    private function ensureAccess(Request $request, string $code): void
    {
        abort_unless($request->user()->canAccessProject($code), 403, 'You have not been given access to this project.');
    }

    private function ensureCategory(string $category): void
    {
        abort_unless(array_key_exists($category, config('sed.categories')), 404);
    }
}
