@extends('layouts.app')
@section('title', 'Inventory')

@php
    $canManage = auth()->user()->canManageFiles();
    $canDelete = auth()->user()->isSuperAdmin();
@endphp

@section('content')
    <div class="page-head">
        <div><h1>Inventory</h1><p class="muted">Division equipment, supplies and property records.</p></div>
        @if ($canManage)
            <button type="button" class="btn btn--primary" data-resource-create="inventory-modal"><x-icon name="plus" /> Add item</button>
        @endif
    </div>

    <div class="grid grid--stats grid--stats-3">
        <div class="stat"><span class="stat__value">{{ number_format($totals->records) }}</span><span class="stat__label">Records</span></div>
        <div class="stat"><span class="stat__value">{{ number_format($totals->quantity) }}</span><span class="stat__label">Total quantity</span></div>
        <div class="stat"><span class="stat__value">₱{{ number_format($totals->value, 2) }}</span><span class="stat__label">Total value</span></div>
    </div>

    <form method="GET" class="toolbar toolbar--filters" action="{{ route('inventory.index') }}">
        <div class="search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Search item, property no., serial, brand, assignee…">
        </div>
        <select name="category" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $categoryOption)
                <option value="{{ $categoryOption }}" @selected($category === $categoryOption)>{{ $categoryOption }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            @foreach ($statuses as $statusOption)
                <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ $statusOption }}</option>
            @endforeach
        </select>
        <select name="location" aria-label="Location">
            <option value="">All locations</option>
            @foreach ($locations as $locationOption)
                <option value="{{ $locationOption }}" @selected($location === $locationOption)>{{ $locationOption }}</option>
            @endforeach
        </select>
        <input type="hidden" name="sort" value="{{ request('sort') }}">
        <input type="hidden" name="direction" value="{{ request('direction') }}">
        <button class="btn btn--primary" type="submit">Apply</button>
        @if ($search !== '' || $category !== '' || $status !== '' || $location !== '')
            <a class="btn btn--ghost" href="{{ route('inventory.index') }}">Reset</a>
        @endif
    </form>

    <div class="card card--flush">
        @if ($items->count())
            <div class="table-wrap">
                <table class="table table--inventory">
                    <thead>
                    <tr>
                        <th><x-sortable column="property_number" label="Property No." /></th>
                        <th><x-sortable column="item_name" label="Item" /></th>
                        <th><x-sortable column="category" label="Category" /></th>
                        <th class="text-right"><x-sortable column="quantity" label="Qty" /></th>
                        <th class="text-right"><x-sortable column="unit_cost" label="Unit cost" /></th>
                        <th class="text-right"><x-sortable column="total_cost" label="Total" /></th>
                        <th><x-sortable column="location" label="Location" /></th>
                        <th><x-sortable column="assigned_to" label="Assigned to" /></th>
                        <th><x-sortable column="status" label="Status" /></th>
                        <th><x-sortable column="item_condition" label="Condition" /></th>
                        <th><x-sortable column="date_acquired" label="Acquired" /></th>
                        @if ($canManage)<th class="text-right">Actions</th>@endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td class="nowrap">{{ $item->property_number ?? '—' }}</td>
                            <td>
                                <div class="file-title">{{ $item->item_name }}</div>
                                <div class="muted small">{{ collect([$item->brand_model, $item->serial_number ? 'S/N '.$item->serial_number : null])->filter()->implode(' · ') }}</div>
                            </td>
                            <td>{{ $item->category }}</td>
                            <td class="text-right nowrap">{{ number_format($item->quantity) }} {{ $item->unit }}</td>
                            <td class="text-right nowrap">₱{{ number_format($item->unit_cost, 2) }}</td>
                            <td class="text-right nowrap">₱{{ number_format($item->total_cost, 2) }}</td>
                            <td>{{ $item->location ?? '—' }}</td>
                            <td>{{ $item->assigned_to ?? '—' }}</td>
                            <td><span class="badge badge--{{ \Illuminate\Support\Str::slug($item->status) }}">{{ $item->status }}</span></td>
                            <td>{{ $item->item_condition }}</td>
                            <td class="nowrap">{{ $item->date_acquired?->format('M d, Y') ?? '—' }}</td>
                            @if ($canManage)
                                <td>
                                    <div class="actions">
                                        <button type="button" class="btn btn--ghost btn--sm" data-resource-edit="inventory-modal" data-record="{{ json_encode(\Illuminate\Support\Arr::only($item->toArray(), [
                                            'id', 'property_number', 'item_name', 'category', 'brand_model', 'serial_number', 'description',
                                            'quantity', 'unit', 'unit_cost', 'date_acquired', 'supplier', 'location', 'assigned_to',
                                            'project_code', 'status', 'item_condition', 'remarks',
                                        ])) }}"><x-icon name="edit" /> Edit</button>
                                        @if ($canDelete)
                                            <form method="POST" action="{{ route('inventory.destroy', $item) }}" data-confirm="Delete “{{ $item->item_name }}”?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm" aria-label="Delete"><x-icon name="trash" /></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty">
                <x-icon name="box" class="icon icon--xl" />
                <p><strong>No inventory records found</strong></p>
                <p class="muted">Add an item or adjust your filters.</p>
            </div>
        @endif
    </div>
    {{ $items->links() }}
@endsection

@push('modals')
    @if ($canManage)
        <div class="modal modal--wide" id="inventory-modal" hidden>
            <div class="modal__backdrop" data-modal-close></div>
            <div class="modal__dialog" role="dialog" aria-modal="true">
                <div class="modal__head">
                    <h3 data-modal-title>Add inventory item</h3>
                    <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
                </div>
                <form method="POST" action="{{ route('inventory.store') }}" class="form" data-resource-form
                      data-store-url="{{ route('inventory.store') }}" data-update-base="{{ url('inventory') }}"
                      data-create-title="Add inventory item" data-edit-title="Edit inventory item">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" disabled>

                    <div class="form__grid">
                        <label class="field"><span>Item name *</span><input type="text" name="item_name" required maxlength="255"></label>
                        <label class="field"><span>Property number</span><input type="text" name="property_number" maxlength="60"></label>
                        <label class="field"><span>Category *</span>
                            <input type="text" name="category" list="category-options" required maxlength="100">
                            <datalist id="category-options">
                                @foreach (collect($suggestedCategories)->merge($categories)->unique() as $categoryOption)
                                    <option value="{{ $categoryOption }}"></option>
                                @endforeach
                            </datalist>
                        </label>
                        <label class="field"><span>Brand / model</span><input type="text" name="brand_model" maxlength="150"></label>
                        <label class="field"><span>Serial number</span><input type="text" name="serial_number" maxlength="100"></label>
                        <label class="field"><span>Quantity *</span><input type="number" name="quantity" min="0" value="1" required></label>
                        <label class="field"><span>Unit</span><input type="text" name="unit" maxlength="30" placeholder="pc, set, unit…"></label>
                        <label class="field"><span>Unit cost (₱)</span><input type="number" name="unit_cost" min="0" step="0.01" value="0"></label>
                        <label class="field"><span>Date acquired</span><input type="date" name="date_acquired"></label>
                        <label class="field"><span>Supplier</span><input type="text" name="supplier" maxlength="255"></label>
                        <label class="field"><span>Location</span><input type="text" name="location" list="location-options" maxlength="255">
                            <datalist id="location-options">@foreach ($locations as $locationOption)<option value="{{ $locationOption }}"></option>@endforeach</datalist>
                        </label>
                        <label class="field"><span>Assigned to</span><input type="text" name="assigned_to" maxlength="255"></label>
                        <label class="field"><span>Project code</span>
                            <select name="project_code">
                                <option value="">— None —</option>
                                @foreach ($projects as $projectCode => $projectName)<option value="{{ $projectCode }}">{{ $projectCode }} | {{ $projectName }}</option>@endforeach
                            </select>
                        </label>
                        <label class="field"><span>Status *</span>
                            <select name="status" required>@foreach ($statuses as $statusOption)<option value="{{ $statusOption }}">{{ $statusOption }}</option>@endforeach</select>
                        </label>
                        <label class="field"><span>Condition *</span>
                            <select name="item_condition" required>@foreach ($conditions as $conditionOption)<option value="{{ $conditionOption }}" @selected($conditionOption === 'Good')>{{ $conditionOption }}</option>@endforeach</select>
                        </label>
                    </div>
                    <label class="field"><span>Description</span><textarea name="description" rows="2" maxlength="2000"></textarea></label>
                    <label class="field"><span>Remarks</span><textarea name="remarks" rows="2" maxlength="2000"></textarea></label>

                    <div class="modal__foot">
                        <button type="button" class="btn btn--ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn btn--primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
