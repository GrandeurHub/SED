<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\DocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function __construct(private DocumentStorage $storage)
    {
    }

    public function index(Request $request, string $type): View
    {
        $this->ensureType($type);

        $search = trim((string) $request->query('q', ''));
        $contractor = (string) $request->query('contractor', '');
        $year = (string) $request->query('year', '');

        $base = Document::query()
            ->where('module', Document::MODULE_CONTRACT)
            ->where('category', $type);

        $contractors = (clone $base)->whereNotNull('contractor_name')->distinct()->orderBy('contractor_name')->pluck('contractor_name');
        $years = (clone $base)->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');

        $documents = (clone $base)
            ->with('uploader')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('contractor_name', 'like', "%{$search}%")
                        ->orWhere('original_name', 'like', "%{$search}%");
                });
            })
            ->when($contractor !== '', fn ($query) => $query->where('contractor_name', $contractor))
            ->when($year !== '', fn ($query) => $query->where('year', (int) $year))
            ->orderByDesc('year')
            ->orderBy('contractor_name')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('contracts.index', [
            'type' => $type,
            'types' => config('sed.contract_types'),
            'documents' => $documents,
            'contractors' => $contractors,
            'years' => $years,
            'search' => $search,
            'contractor' => $contractor,
            'year' => $year,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->ensureType($type);

        // The contract period must fall inside the year that was entered.
        $year = (int) $request->input('year');

        $validated = $request->validate([
            'contractor_name' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'between:1990,2100'],
            'period_from' => ['required', 'date_format:Y-m-d', "after_or_equal:{$year}-01-01", "before_or_equal:{$year}-12-31"],
            'period_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_from', "before_or_equal:{$year}-12-31"],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => [
                'file',
                'mimes:'.implode(',', config('sed.allowed_extensions')),
                'max:'.config('sed.max_upload_kilobytes'),
            ],
        ]);

        $files = $request->file('files');

        foreach ($files as $file) {
            $this->storage->store($file, [
                'module' => Document::MODULE_CONTRACT,
                'category' => $type,
                'contractor_name' => $validated['contractor_name'],
                'year' => (int) $validated['year'],
                'period_from' => $validated['period_from'],
                'period_to' => $validated['period_to'],
            ]);
        }

        return back()->with('status', count($files).' file(s) uploaded.');
    }

    private function ensureType(string $type): void
    {
        abort_unless(array_key_exists($type, config('sed.contract_types')), 404);
    }
}
