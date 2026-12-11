<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryPerson;
use App\Services\PdfTable;
use App\Services\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    private const SORTABLE = [
        'barcode_number', 'item_name', 'category', 'quantity', 'unit_cost', 'total_cost',
        'location', 'accountable', 'co_accountable', 'item_condition', 'date_acquired',
    ];

    public function index(Request $request): View
    {
        $filtered = $this->filtered($request);

        // One tile per category. The category filter itself is left out so the tiles keep showing every category.
        $categoryStats = $this->filtered($request, false)->toBase()
            ->selectRaw('category, count(*) as records, coalesce(sum(quantity), 0) as quantity, coalesce(sum(quantity * unit_cost), 0) as value')
            ->groupBy('category')
            ->orderBy('category')
            ->get();

        $items = $this->sorted(clone $filtered, $request)
            ->with('components')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'categoryStats' => $categoryStats,
            'search' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
            'condition' => (string) $request->query('condition', ''),
            'location' => (string) $request->query('location', ''),
            'accountable' => (string) $request->query('accountable', ''),
            'coAccountable' => (string) $request->query('co_accountable', ''),
            'categories' => InventoryItem::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'locations' => InventoryItem::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location'),
            'conditions' => config('sed.inventory.conditions'),
            'accountables' => $accountables = InventoryPerson::names(InventoryPerson::TYPE_ACCOUNTABLE),
            'coAccountables' => $coAccountables = InventoryPerson::names(InventoryPerson::TYPE_CO_ACCOUNTABLE),
            'people' => InventoryPerson::names(),
            'peopleModels' => InventoryPerson::query()->get()->keyBy('name'),
            'personTypes' => InventoryPerson::TYPES,
            'peopleUsage' => $this->peopleUsage(),
            // Filters also list people who are on older records but were removed from the list.
            'accountableFilter' => $this->filterOptions($accountables, 'accountable'),
            'coAccountableFilter' => $this->filterOptions($coAccountables, 'co_accountable'),
            'setComponents' => config('sed.inventory.set_components'),
            'suggestedCategories' => config('sed.inventory.categories'),
        ]);
    }

    /**
     * Download the inventory (with the filters and sorting currently applied) as .xlsx or .pdf.
     */
    public function export(Request $request, string $format, XlsxWriter $xlsx, PdfTable $pdf): Response
    {
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $items = $this->sorted($this->filtered($request), $request)->with('components')->get();

        $subtitle = $this->subtitle($request, $items->count());

        $totalQuantity = (int) $items->sum('quantity');
        $totalValue = (float) $items->sum(fn (InventoryItem $item) => $item->quantity * (float) $item->unit_cost);
        $fileName = 'SED-Inventory-'.now()->format('Y-m-d');

        if ($format === 'xlsx') {
            $columns = [
                ['label' => 'Barcode Number', 'width' => 18, 'type' => 'text'],
                ['label' => 'Item', 'width' => 32, 'type' => 'text'],
                ['label' => 'Category', 'width' => 18, 'type' => 'text'],
                ['label' => 'Brand / Model', 'width' => 20, 'type' => 'text'],
                ['label' => 'Serial Number', 'width' => 18, 'type' => 'text'],
                ['label' => 'Quantity', 'width' => 10, 'type' => 'integer'],
                ['label' => 'Unit', 'width' => 8, 'type' => 'text'],
                ['label' => 'Unit Cost', 'width' => 14, 'type' => 'money'],
                ['label' => 'Total Cost', 'width' => 15, 'type' => 'money'],
                ['label' => 'Location', 'width' => 20, 'type' => 'text'],
                ['label' => 'Accountable', 'width' => 22, 'type' => 'text'],
                ['label' => 'Co-Accountable', 'width' => 22, 'type' => 'text'],
                ['label' => 'Condition', 'width' => 11, 'type' => 'text'],
                ['label' => 'Date Acquired', 'width' => 15, 'type' => 'date'],
                ['label' => 'Remarks', 'width' => 30, 'type' => 'text'],
            ];

            // Each part of a set is listed under its set, with the person it is assigned to.
            $rows = $items->flatMap(fn (InventoryItem $item) => collect([[
                $item->barcode_number,
                $item->item_name,
                $item->category,
                $item->brand_model,
                $item->serial_number,
                $item->quantity,
                $item->unit,
                $item->unit_cost,
                $item->total_cost,
                $item->location,
                $item->accountable,
                $item->co_accountable,
                $item->item_condition,
                $item->date_acquired,
                $item->remarks,
            ]])->concat($item->components->map(fn ($component) => [
                null, '- '.$component->name, null, null, null, null, null, null, null,
                null, $component->accountable, null, null, null, null,
            ])))->values()->all();

            $contents = $xlsx->make('SED Inventory', $subtitle, $columns, $rows, [5 => $totalQuantity, 8 => $totalValue]);

            return response($contents, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$fileName.'.xlsx"',
                'Content-Length' => (string) strlen($contents),
            ]);
        }

        $columns = [
            ['label' => 'Barcode Number', 'weight' => 12],
            ['label' => 'Item', 'weight' => 20],
            ['label' => 'Category', 'weight' => 12],
            ['label' => 'Qty', 'weight' => 6, 'align' => 'right'],
            ['label' => 'Unit Cost (PHP)', 'weight' => 10, 'align' => 'right'],
            ['label' => 'Total Cost (PHP)', 'weight' => 11, 'align' => 'right'],
            ['label' => 'Location', 'weight' => 12],
            ['label' => 'Accountable', 'weight' => 12.5],
            ['label' => 'Co-Accountable', 'weight' => 12.5],
            ['label' => 'Condition', 'weight' => 9],
            ['label' => 'Date Acquired', 'weight' => 9.5],
        ];

        $rows = $items->flatMap(fn (InventoryItem $item) => collect([[
            (string) $item->barcode_number,
            (string) $item->item_name,
            (string) $item->category,
            trim(number_format($item->quantity).' '.$item->unit),
            number_format((float) $item->unit_cost, 2),
            number_format($item->total_cost, 2),
            (string) $item->location,
            (string) $item->accountable,
            (string) $item->co_accountable,
            (string) $item->item_condition,
            $item->date_acquired?->format('M d, Y') ?? '',
        ]])->concat($item->components->map(fn ($component) => [
            '', '- '.$component->name, '', '', '', '', '', (string) $component->accountable, '', '', '',
        ])))->values()->all();

        $totals = ['TOTAL', '', '', number_format($totalQuantity), '', number_format($totalValue, 2), '', '', '', '', ''];

        $contents = $pdf->make('SED Inventory', $subtitle, $columns, $rows, $totals, 'SED Inventory');

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'.pdf"',
            'Content-Length' => (string) strlen($contents),
        ]);
    }

    /**
     * A clean, print-ready page with every record that matches the current filters (not just the visible page).
     */
    public function print(Request $request): View
    {
        $items = $this->sorted($this->filtered($request), $request)->with('components')->get();

        return view('inventory.print', [
            'items' => $items,
            'subtitle' => $this->subtitle($request, $items->count()),
            'totalQuantity' => (int) $items->sum('quantity'),
            'totalValue' => (float) $items->sum(fn (InventoryItem $item) => $item->quantity * (float) $item->unit_cost),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['unit_cost'] ??= 0;

        DB::transaction(function () use ($validated) {
            $item = InventoryItem::create(Arr::except($validated, ['components']));
            $this->syncComponents($item, $validated);
        });

        return back()->with('status', 'Inventory item added.');
    }

    public function update(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        $validated = $request->validate($this->rules($inventoryItem));
        $validated['unit_cost'] ??= 0;

        DB::transaction(function () use ($inventoryItem, $validated) {
            $inventoryItem->update(Arr::except($validated, ['components']));
            $this->syncComponents($inventoryItem, $validated);
        });

        return back()->with('status', 'Inventory item updated.');
    }

    public function destroy(InventoryItem $inventoryItem): RedirectResponse
    {
        $inventoryItem->delete();

        return back()->with('status', 'Inventory item deleted.');
    }

    /**
     * @return Builder<InventoryItem>
     */
    private function filtered(Request $request, bool $withCategory = true): Builder
    {
        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $condition = (string) $request->query('condition', '');
        $location = (string) $request->query('location', '');
        $accountable = (string) $request->query('accountable', '');
        $coAccountable = (string) $request->query('co_accountable', '');

        return InventoryItem::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('item_name', 'like', "%{$search}%")
                        ->orWhere('barcode_number', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('brand_model', 'like', "%{$search}%")
                        ->orWhere('accountable', 'like', "%{$search}%")
                        ->orWhere('co_accountable', 'like', "%{$search}%")
                        ->orWhereHas('components', function ($components) use ($search) {
                            $components->where('name', 'like', "%{$search}%")
                                ->orWhere('accountable', 'like', "%{$search}%");
                        });
                });
            })
            ->when($withCategory && $category !== '', fn ($query) => $query->where('category', $category))
            ->when($condition !== '', fn ($query) => $query->where('item_condition', $condition))
            ->when($location !== '', fn ($query) => $query->where('location', $location))
            // A set also matches when one of its parts is assigned to that person.
            ->when($accountable !== '', fn ($query) => $query->where(function ($inner) use ($accountable) {
                $inner->where('accountable', $accountable)
                    ->orWhereHas('components', fn ($components) => $components->where('accountable', $accountable));
            }))
            ->when($coAccountable !== '', fn ($query) => $query->where('co_accountable', $coAccountable));
    }

    private function subtitle(Request $request, int $count): string
    {
        $descriptions = [];
        if (trim((string) $request->query('q', '')) !== '') {
            $descriptions[] = 'Search: '.trim((string) $request->query('q'));
        }
        foreach ([
            'category' => 'Category', 'condition' => 'Condition', 'location' => 'Location',
            'accountable' => 'Accountable', 'co_accountable' => 'Co-Accountable',
        ] as $key => $label) {
            if ((string) $request->query($key, '') !== '') {
                $descriptions[] = $label.': '.$request->query($key);
            }
        }

        return 'Exported '.now()->format('M d, Y h:i A').'  |  '
            .($descriptions === [] ? 'All records' : implode(', ', $descriptions))
            .'  |  '.$count.' record(s)';
    }

    /**
     * @param  array<int, string>  $people
     * @return array<int, string>
     */
    private function filterOptions(array $people, string $column): array
    {
        $used = InventoryItem::query()->whereNotNull($column)->where($column, '!=', '')->distinct()->pluck($column)->all();

        return collect($people)->merge($used)->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /**
     * How many items each person is currently named on (as Accountable or Co-Accountable).
     *
     * @return array<string, int>
     */
    private function peopleUsage(): array
    {
        $usage = [];
        foreach (['accountable', 'co_accountable'] as $column) {
            InventoryItem::query()->whereNotNull($column)->groupBy($column)
                ->selectRaw("{$column} as name, count(*) as total")->get()
                ->each(function ($row) use (&$usage) {
                    $usage[$row->name] = ($usage[$row->name] ?? 0) + (int) $row->total;
                });
        }

        return $usage;
    }

    /**
     * @param  Builder<InventoryItem>  $query
     * @return Builder<InventoryItem>
     */
    private function sorted(Builder $query, Request $request): Builder
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'item_name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'total_cost') {
            $query->orderByRaw("quantity * unit_cost {$direction}");
        } else {
            $query->orderBy($sort, $direction);
        }

        return $query->orderBy('id');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?InventoryItem $inventoryItem = null): array
    {
        return [
            'barcode_number' => ['nullable', 'string', 'max:60', Rule::unique('inventory_items', 'barcode_number')->ignore($inventoryItem?->id)],
            'item_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'brand_model' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'unit' => ['nullable', 'string', 'max:30'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'date_acquired' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            // Chosen from the managed list, but an item keeps whatever value it already had so old records can still be saved.
            'accountable' => ['nullable', 'string', 'max:255', Rule::in($this->allowedPeople($inventoryItem, 'accountable'))],
            'co_accountable' => ['nullable', 'string', 'max:255', Rule::in($this->allowedPeople($inventoryItem, 'co_accountable'))],
            'item_condition' => ['required', Rule::in(config('sed.inventory.conditions'))],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'components' => ['nullable', 'array', 'max:30'],
            'components.*.name' => ['nullable', 'string', 'max:150'],
            'components.*.accountable' => ['nullable', 'string', Rule::in($this->allowedPeople($inventoryItem, 'components'))],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function allowedPeople(?InventoryItem $inventoryItem, string $field): array
    {
        // Accountable = Permanent Employees, Co-Accountable = Service Contractors; set parts can go to anyone on the list.
        [$names, $kept] = match ($field) {
            'accountable' => [InventoryPerson::names(InventoryPerson::TYPE_ACCOUNTABLE), [$inventoryItem?->accountable]],
            'co_accountable' => [InventoryPerson::names(InventoryPerson::TYPE_CO_ACCOUNTABLE), [$inventoryItem?->co_accountable]],
            default => [InventoryPerson::names(), $inventoryItem ? $inventoryItem->components->pluck('accountable')->all() : []],
        };

        return array_values(array_filter([...$names, ...$kept], fn ($name) => filled($name)));
    }

    /**
     * Save the parts of an IT Equipment set. Any other kind of item has no parts.
     *
     * @param  array<string, mixed>  $validated
     */
    private function syncComponents(InventoryItem $item, array $validated): void
    {
        $components = InventoryItem::canHaveComponents($validated['category'] ?? null, $validated['unit'] ?? null)
            ? collect($validated['components'] ?? [])->filter(fn ($component) => filled($component['name'] ?? null))->values()
            : collect();

        $item->components()->delete();

        foreach ($components as $position => $component) {
            $item->components()->create([
                'name' => trim($component['name']),
                'accountable' => $component['accountable'] ?? null,
                'position' => $position,
            ]);
        }
    }
}
