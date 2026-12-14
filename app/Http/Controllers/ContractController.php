<?php

namespace App\Http\Controllers;

use App\Models\ContractPosition;
use App\Models\Document;
use App\Models\User;
use App\Services\DocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

        // Filter list: the accounts that have files in this tab.
        $contractorIds = (clone $base)->whereNotNull('contractor_user_id')->distinct()->pluck('contractor_user_id');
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
            ->when($contractor !== '', fn ($query) => $query->where('contractor_user_id', (int) $contractor))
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
            // Only accounts with an ID number can be chosen as service contractors.
            'serviceContractors' => User::query()->contractors()->get(),
            'positions' => ContractPosition::names(),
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
            'contractor_user_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereNotNull('id_number')->where('id_number', '!=', '')->whereNull('deleted_at')),
            ],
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
        $contractor = User::query()->contractors()->findOrFail($validated['contractor_user_id']);

        foreach ($files as $file) {
            $this->storage->store($file, [
                'module' => Document::MODULE_CONTRACT,
                'category' => $type,
                'contractor_name' => $contractor->contractor_name,
                'contractor_user_id' => $contractor->id,
                'contractor_id_number' => $contractor->id_number,
                'position' => $validated['position'] ?? null,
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
