<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    private const SORTABLE = [
        'property_number', 'item_name', 'category', 'quantity', 'unit_cost', 'total_cost',
        'location', 'assigned_to', 'status', 'item_condition', 'date_acquired',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');
        $location = (string) $request->query('location', '');

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'item_name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $filtered = InventoryItem::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('item_name', 'like', "%{$search}%")
                        ->orWhere('property_number', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('brand_model', 'like', "%{$search}%")
                        ->orWhere('assigned_to', 'like', "%{$search}%")
                        ->orWhere('supplier', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($location !== '', fn ($query) => $query->where('location', $location));

        $totals = (clone $filtered)->toBase()
            ->selectRaw('count(*) as records, coalesce(sum(quantity), 0) as quantity, coalesce(sum(quantity * unit_cost), 0) as value')
            ->first();

        $items = (clone $filtered)
            ->when(
                $sort === 'total_cost',
                fn ($query) => $query->orderByRaw("quantity * unit_cost {$direction}"),
                fn ($query) => $query->orderBy($sort, $direction),
            )
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'totals' => $totals,
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'location' => $location,
            'categories' => InventoryItem::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'locations' => InventoryItem::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location'),
            'statuses' => config('sed.inventory.statuses'),
            'conditions' => config('sed.inventory.conditions'),
            'suggestedCategories' => config('sed.inventory.categories'),
            'projects' => config('sed.projects'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['unit_cost'] ??= 0;

        InventoryItem::create($validated);

        return back()->with('status', 'Inventory item added.');
    }

    public function update(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        $validated = $request->validate($this->rules($inventoryItem));
        $validated['unit_cost'] ??= 0;

        $inventoryItem->update($validated);

        return back()->with('status', 'Inventory item updated.');
    }

    public function destroy(InventoryItem $inventoryItem): RedirectResponse
    {
        $inventoryItem->delete();

        return back()->with('status', 'Inventory item deleted.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?InventoryItem $inventoryItem = null): array
    {
        return [
            'property_number' => ['nullable', 'string', 'max:60', Rule::unique('inventory_items', 'property_number')->ignore($inventoryItem?->id)],
            'item_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'brand_model' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'unit' => ['nullable', 'string', 'max:30'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'date_acquired' => ['nullable', 'date'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'assigned_to' => ['nullable', 'string', 'max:255'],
            'project_code' => ['nullable', Rule::in(array_keys(config('sed.projects')))],
            'status' => ['required', Rule::in(config('sed.inventory.statuses'))],
            'item_condition' => ['required', Rule::in(config('sed.inventory.conditions'))],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
