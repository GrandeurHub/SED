<?php

namespace App\Http\Controllers;

use App\Models\ContractPosition;
use App\Models\Document;
use App\Models\User;
use App\Services\DocumentStorage;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
        $requestType = $type === 'rfp' && array_key_exists((string) $request->query('request_type', ''), Document::REQUEST_TYPES)
            ? (string) $request->query('request_type')
            : '';

        $user = $request->user();
        $ownOnly = $user->seesOnlyOwnContracts();

        // A plain User only sees the contracts filed under their own account.
        $base = Document::query()
            ->where('module', Document::MODULE_CONTRACT)
            ->where('category', $type)
            ->when($ownOnly, fn ($query) => $query->where('contractor_user_id', $user->id));

        // Filter list: the accounts that have files in this tab.
        $contractorIds = $ownOnly ? [] : (clone $base)->whereNotNull('contractor_user_id')->distinct()->pluck('contractor_user_id');
        $contractors = User::withTrashed()->whereIn('id', $contractorIds)
            ->orderByRaw('LOWER(last_name)')->orderByRaw('LOWER(first_name)')->get();
        $years = (clone $base)->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');

        $documents = (clone $base)
            ->with(['uploader', 'contractorUser'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('contractor_name', 'like', "%{$search}%")
                        ->orWhere('contractor_id_number', 'like', "%{$search}%")
                        ->orWhere('original_name', 'like', "%{$search}%")
                        ->orWhereHas('contractorUser', function ($user) use ($search) {
                            $user->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('id_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($contractor !== '' && ! $ownOnly, fn ($query) => $query->where('contractor_user_id', (int) $contractor))
            ->when($year !== '', fn ($query) => $query->where('year', (int) $year))
            ->when($requestType !== '', fn ($query) => $query->where('request_type', $requestType));

        // The list can be sorted by clicking the column headers.
        $sortColumns = [
            'request' => 'request_type',
            'contractor' => 'contractor_name',
            'id' => 'contractor_id_number',
            'position' => 'position',
            'year' => 'year',
            'period' => 'period_from',
            'size' => 'size',
            'added' => 'created_at',
        ];
        $sort = (string) $request->query('sort', '');
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'by') {
            $documents->orderBy(User::withTrashed()->select('name')->whereColumn('users.id', 'documents.uploaded_by'), $direction);
        } elseif (array_key_exists($sort, $sortColumns)) {
            $documents->orderBy($sortColumns[$sort], $direction);
        } else {
            $documents->orderByDesc('year');
        }

        $documents = $documents
            ->orderBy('contractor_name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return view('contracts.index', [
            'type' => $type,
            'types' => config('sed.contract_types'),
            'documents' => $documents,
            'contractors' => $contractors,
            'canFilterContractor' => ! $ownOnly,
            'perPage' => PerPage::from($request),
            // Deleted contracts of this tab, for the Restore button (Super Administrators and Administrators).
            'deletedDocuments' => $user->canManageFiles()
                ? Document::onlyTrashed()
                    ->where('module', Document::MODULE_CONTRACT)
                    ->where('category', $type)
                    ->with('contractorUser')
                    ->orderByDesc('deleted_at')
                    ->get()
                : collect(),
            // Only accounts with an ID number can be chosen as service contractors.
            'serviceContractors' => User::query()->contractors()->get(),
            'positions' => ContractPosition::names(),
            'years' => $years,
            'search' => $search,
            'contractor' => $contractor,
            'year' => $year,
            'requestTypes' => Document::REQUEST_TYPES,
            'requestType' => $requestType,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->ensureType($type);

        // The contract period must fall inside the year that was entered.
        $year = (int) $request->input('year');

        // An RFP starts with its type. Renewal and Replacement are for a service contractor; a New Vacancy has none yet.
        $isRfp = $type === 'rfp';
        $requestType = $isRfp ? (string) $request->input('request_type') : null;
        $needsContractor = ! $isRfp || in_array($requestType, Document::REQUEST_TYPES_WITH_CONTRACTOR, true);

        $validated = $request->validate([
            'request_type' => $isRfp ? ['required', Rule::in(array_keys(Document::REQUEST_TYPES))] : ['nullable'],
            'contractor_user_id' => $needsContractor ? [
                'required', 'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereNotNull('id_number')->where('id_number', '!=', '')->whereNull('deleted_at')),
            ] : ['nullable'],
            'position' => ['nullable', 'string', Rule::in(ContractPosition::names())],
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
        $contractor = $needsContractor ? User::query()->contractors()->findOrFail($validated['contractor_user_id']) : null;

        foreach ($files as $file) {
            $this->storage->store($file, [
                'module' => Document::MODULE_CONTRACT,
                'category' => $type,
                'request_type' => $requestType,
                'contractor_name' => $contractor?->contractor_name,
                'contractor_user_id' => $contractor?->id,
                'contractor_id_number' => $contractor?->id_number,
                'position' => $validated['position'] ?? null,
                'year' => (int) $validated['year'],
                'period_from' => $validated['period_from'],
                'period_to' => $validated['period_to'],
            ]);
        }

        return back()->with('status', count($files).' file(s) uploaded.');
    }

    /**
     * Download the ticked contracts or RFPs as one ZIP file. Only files this account is allowed to see are included.
     */
    public function download(Request $request, string $type): BinaryFileResponse|RedirectResponse
    {
        $this->ensureType($type);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Tick at least one file to download.',
            'ids.min' => 'Tick at least one file to download.',
        ]);

        if (! class_exists(\ZipArchive::class)) {
            return back()->withErrors(['ids' => 'ZIP downloads need the PHP "zip" extension. Enable extension=zip in php.ini and restart the server.']);
        }

        $documents = Document::query()
            ->with('contractorUser')
            ->where('module', Document::MODULE_CONTRACT)
            ->where('category', $type)
            ->whereIn('id', $validated['ids'])
            ->visibleTo($request->user())
            ->orderBy('contractor_name')
            ->orderBy('year')
            ->orderBy('id')
            ->get();

        $path = tempnam(sys_get_temp_dir(), 'sedzip');
        $zip = new \ZipArchive();

        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors(['ids' => 'The ZIP file could not be created.']);
        }

        $added = 0;
        $used = [];

        foreach ($documents as $document) {
            if (! Storage::disk('local')->exists($document->path)) {
                continue;
            }

            $zip->addFile(Storage::disk('local')->path($document->path), $this->zipEntryName($document, $used));
            $added++;
        }

        $zip->close();

        if ($added === 0) {
            @unlink($path);

            return back()->withErrors(['ids' => 'None of the selected files could be found.']);
        }

        $label = config('sed.contract_types')[$type] ?? $type;
        $name = 'service-contractors-'.strtolower($label).'-'.now()->format('Y-m-d').'.zip';

        return response()->download($path, $name, ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /**
     * "21-0126 Borja, Zharen May Z. - 2026 - rfp.pdf". Adds (2), (3)… when two files would get the same name.
     *
     * @param  array<string, int>  $used
     */
    private function zipEntryName(Document $document, array &$used): string
    {
        $id = $document->contractor_id_number_label;
        $prefix = $id === '—' ? '' : $id.' ';
        // A New Vacancy has no contractor, so the file is named after its type instead.
        $who = $document->contractor_user_id || filled($document->contractor_name)
            ? $document->contractor_full_name
            : ($document->request_type_label ?? 'No contractor');
        $base = $prefix.$who.($document->year ? ' - '.$document->year : '').' - '.$document->original_name;
        $base = trim((string) preg_replace('#[\\\\/:*?"<>|\x00-\x1f]+#', '', $base));

        $key = mb_strtolower($base);
        $used[$key] = ($used[$key] ?? 0) + 1;

        if ($used[$key] === 1) {
            return $base;
        }

        $extension = pathinfo($base, PATHINFO_EXTENSION);
        $stem = $extension === '' ? $base : substr($base, 0, -(strlen($extension) + 1));

        return $stem.' ('.$used[$key].')'.($extension === '' ? '' : '.'.$extension);
    }

    private function ensureType(string $type): void
    {
        abort_unless(array_key_exists($type, config('sed.contract_types')), 404);
    }
}
