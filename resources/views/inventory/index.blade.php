@extends('layouts.app')
@section('title', 'Inventory')

@php
    $columnCount = 11 + (auth()->user()->canManageFiles() ? 1 : 0);
    $canManage = auth()->user()->canManageFiles();
    $canDelete = auth()->user()->isSuperAdmin();
@endphp

@section('content')
    <div class="page-head">
        <div><h1>Inventory</h1><p class="muted">Division equipment, supplies and property records.</p></div>
        <div class="page-head__actions">
            <a class="btn btn--gray" href="{{ route('inventory.print', request()->query()) }}" target="_blank" rel="noopener" title="Open a print-ready page of the current list"><x-icon name="printer" /> Print</a>
            <details class="dropdown" data-dropdown>
                <summary class="btn btn--ghost" title="Download the current list"><x-icon name="download" /> Export <x-icon name="chevron" class="icon dropdown__caret" /></summary>
                <div class="dropdown__menu">
                    <a href="{{ route('inventory.export', ['format' => 'xlsx'] + request()->query()) }}">Excel (.xlsx)</a>
                    <a href="{{ route('inventory.export', ['format' => 'pdf'] + request()->query()) }}">PDF (.pdf)</a>
                </div>
            </details>
            @if ($canManage)
                <button type="button" class="btn btn--orange" data-modal-open="people-modal" title="Add or remove names in the Accountable / Co-Accountable lists"><x-icon name="users" /> Manage people</button>
                <button type="button" class="btn btn--primary" data-resource-create="inventory-modal"><x-icon name="plus" /> Add item</button>
            @endif
        </div>
    </div>

    @if ($categoryStats->isNotEmpty())
        <div class="grid grid--categories">
            @foreach ($categoryStats as $stat)
                @php $isActiveCategory = $category === $stat->category; @endphp
                <a class="stat stat--category {{ $isActiveCategory ? 'is-active' : '' }}"
                   href="{{ request()->fullUrlWithQuery(['category' => $isActiveCategory ? null : $stat->category, 'page' => null]) }}"
                   title="{{ $isActiveCategory ? 'Show all categories' : 'Show only '.$stat->category }}">
                    <span class="stat__title">{{ $stat->category }}</span>
                    <span class="stat__value">{{ number_format($stat->quantity) }}</span>
                    <span class="stat__label">{{ number_format($stat->records) }} {{ \Illuminate\Support\Str::plural('record', $stat->records) }} · ₱{{ number_format($stat->value, 2) }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <form method="GET" class="toolbar toolbar--filters" action="{{ route('inventory.index') }}">
        <div class="search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Search item, barcode no., serial, brand, accountable…">
        </div>
        <select name="category" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $categoryOption)
                <option value="{{ $categoryOption }}" @selected($category === $categoryOption)>{{ $categoryOption }}</option>
            @endforeach
        </select>
        <select name="condition" aria-label="Condition">
            <option value="">All conditions</option>
            @foreach ($conditions as $conditionOption)
                <option value="{{ $conditionOption }}" @selected($condition === $conditionOption)>{{ $conditionOption }}</option>
            @endforeach
        </select>
        <select name="location" aria-label="Location">
            <option value="">All locations</option>
            @foreach ($locations as $locationOption)
                <option value="{{ $locationOption }}" @selected($location === $locationOption)>{{ $locationOption }}</option>
            @endforeach
        </select>
        <select name="accountable" aria-label="Accountable">
            <option value="">All accountable</option>
            @foreach ($accountableFilter as $personOption)
                <option value="{{ $personOption }}" @selected($accountable === $personOption)>{{ $personOption }}</option>
            @endforeach
        </select>
        <select name="co_accountable" aria-label="Co-Accountable">
            <option value="">All co-accountable</option>
            @foreach ($coAccountableFilter as $personOption)
                <option value="{{ $personOption }}" @selected($coAccountable === $personOption)>{{ $personOption }}</option>
            @endforeach
        </select>
        <input type="hidden" name="sort" value="{{ request('sort') }}">
        <input type="hidden" name="direction" value="{{ request('direction') }}">
        <button class="btn btn--primary" type="submit">Apply</button>
        @if ($search !== '' || $category !== '' || $condition !== '' || $location !== '' || $accountable !== '' || $coAccountable !== '')
            <a class="btn btn--ghost" href="{{ route('inventory.index') }}">Reset</a>
        @endif
    </form>

    <div class="card card--flush">
        @if ($items->count())
            <div class="table-wrap">
                <table class="table table--inventory">
                    <thead>
                    <tr>
                        <th><x-sortable column="barcode_number" label="Barcode No." /></th>
                        <th><x-sortable column="item_name" label="Item" /></th>
                        <th><x-sortable column="category" label="Category" /></th>
                        <th class="text-right"><x-sortable column="quantity" label="Qty" /></th>
                        <th class="text-right"><x-sortable column="unit_cost" label="Unit cost" /></th>
                        <th class="text-right"><x-sortable column="total_cost" label="Total" /></th>
                        <th><x-sortable column="location" label="Location" /></th>
                        <th><x-sortable column="accountable" label="Accountable" /></th>
                        <th><x-sortable column="co_accountable" label="Co-Accountable" /></th>
                        <th><x-sortable column="item_condition" label="Condition" /></th>
                        <th><x-sortable column="date_acquired" label="Acquired" /></th>
                        @if ($canManage)<th class="text-right">Actions</th>@endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td class="nowrap">{{ $item->barcode_number ?? '—' }}</td>
                            <td>
                                <div class="file-title">{{ $item->item_name }}</div>
                                <div class="muted small">{{ collect([$item->brand_model, $item->serial_number ? 'S/N '.$item->serial_number : null])->filter()->implode(' · ') }}</div>
                                @if ($item->components->isNotEmpty())
                                    <button type="button" class="component-toggle" data-component-toggle="components-{{ $item->id }}" aria-expanded="false">
                                        <x-icon name="chevron" /> {{ $item->components->count() }} component(s)
                                    </button>
                                @endif
                            </td>
                            <td>{{ $item->category }}</td>
                            <td class="text-right nowrap">{{ number_format($item->quantity) }} {{ $item->unit }}</td>
                            <td class="text-right nowrap">₱{{ number_format($item->unit_cost, 2) }}</td>
                            <td class="text-right nowrap">₱{{ number_format($item->total_cost, 2) }}</td>
                            <td>{{ $item->location ?? '—' }}</td>
                            <td>{{ $item->accountable ?? '—' }}</td>
                            <td>{{ $item->co_accountable ?? '—' }}</td>
                            <td><span class="badge badge--{{ \Illuminate\Support\Str::slug($item->item_condition) }}">{{ $item->item_condition }}</span></td>
                            <td class="nowrap">{{ $item->date_acquired?->format('M d, Y') ?? '—' }}</td>
                            @if ($canManage)
                                @php
                                    $record = \Illuminate\Support\Arr::only($item->toArray(), [
                                        'id', 'barcode_number', 'item_name', 'category', 'brand_model', 'serial_number',
                                        'quantity', 'unit', 'unit_cost', 'date_acquired', 'location', 'accountable', 'co_accountable',
                                        'item_condition', 'remarks',
                                    ]);
                                    $record['components'] = $item->components
                                        ->map(fn ($component) => ['name' => $component->name, 'accountable' => $component->accountable])
                                        ->values()
                                        ->all();
                                @endphp
                                <td>
                                    <div class="actions">
                                        <button type="button" class="btn btn--ghost btn--sm" data-resource-edit="inventory-modal" data-record="{{ json_encode($record) }}"><x-icon name="edit" /> Edit</button>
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
                        @if ($item->components->isNotEmpty())
                            <tr class="component-row" id="components-{{ $item->id }}" hidden>
                                <td colspan="{{ $columnCount }}">
                                    <ul class="component-list">
                                        @foreach ($item->components as $component)
                                            <li>
                                                <strong>{{ $component->name }}</strong>
                                                <span class="muted">—</span>
                                                @if ($component->accountable)
                                                    {{ $component->accountable }}
                                                @else
                                                    <span class="muted">{{ $item->accountable ? $item->accountable.' (same as set)' : 'Not assigned' }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endif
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
                        <label class="field"><span>Barcode number</span><input type="text" name="barcode_number" maxlength="60"></label>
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
                        <label class="field"><span>Unit</span><input type="text" name="unit" list="unit-options" maxlength="30" placeholder="pc, set, unit…">
                            <datalist id="unit-options"><option value="pc"></option><option value="set"></option><option value="unit"></option><option value="pack"></option><option value="box"></option></datalist></label>
                        <label class="field"><span>Unit cost (₱)</span><input type="number" name="unit_cost" min="0" step="0.01" value="0"></label>
                        <label class="field"><span>Date acquired</span><input type="date" name="date_acquired"></label>
                        <label class="field"><span>Location</span><input type="text" name="location" list="location-options" maxlength="255">
                            <datalist id="location-options">@foreach ($locations as $locationOption)<option value="{{ $locationOption }}"></option>@endforeach</datalist>
                        </label>
                        <label class="field"><span>Accountable</span>
                            <select name="accountable">
                                <option value="">— None —</option>
                                @foreach ($accountables as $personOption)<option value="{{ $personOption }}">{{ $personOption }}</option>@endforeach
                            </select>
                        </label>
                        <label class="field"><span>Co-Accountable</span>
                            <select name="co_accountable">
                                <option value="">— None —</option>
                                @foreach ($coAccountables as $personOption)<option value="{{ $personOption }}">{{ $personOption }}</option>@endforeach
                            </select>
                        </label>
                        <label class="field"><span>Condition *</span>
                            <select name="item_condition" required>@foreach ($conditions as $conditionOption)<option value="{{ $conditionOption }}" @selected($conditionOption === 'Serviceable')>{{ $conditionOption }}</option>@endforeach</select>
                        </label>
                    </div>
                    <div class="set-components" data-set-components data-preset='@json($setComponents)' hidden>
                        <div class="set-components__head">
                            <strong>Set components</strong>
                            <span class="muted small">Each part of this set can be assigned to a different person. Record one set per item so every set keeps its own parts.</span>
                        </div>
                        <div class="set-components__rows" data-component-rows></div>
                        <div class="set-components__actions">
                            <button type="button" class="btn btn--ghost btn--sm" data-component-add><x-icon name="plus" /> Add component</button>
                            <button type="button" class="btn btn--ghost btn--sm" data-component-preset>Add Desktop Set parts</button>
                        </div>
                        <datalist id="component-options">@foreach ($setComponents as $componentOption)<option value="{{ $componentOption }}"></option>@endforeach</datalist>
                        <template data-component-template>
                            <div class="set-components__row">
                                <input type="text" name="components[__INDEX__][name]" list="component-options" maxlength="150" placeholder="Component (e.g. Monitor)">
                                <select name="components[__INDEX__][accountable]" aria-label="Assigned to">
                                    <option value="">Same as Accountable</option>
                                    @foreach ($people as $personOption)<option value="{{ $personOption }}">{{ $personOption }}</option>@endforeach
                                </select>
                                <button type="button" class="icon-btn" data-component-remove aria-label="Remove component"><x-icon name="x" /></button>
                            </div>
                        </template>
                    </div>
                    <label class="field"><span>Remarks</span><textarea name="remarks" rows="2" maxlength="2000"></textarea></label>

                    <div class="modal__foot">
                        <button type="button" class="btn btn--ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn btn--primary">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal" id="people-modal" @unless (session('keep_people_open')) hidden @endunless>
            <div class="modal__backdrop" data-modal-close></div>
            <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="people-title">
                <div class="modal__head">
                    <h3 id="people-title">Accountable &amp; Co-Accountable list</h3>
                    <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
                </div>
                <p class="muted small"><strong>Accountable</strong> is for Permanent Employees and <strong>Co-Accountable</strong> is for Service Contractors. Names appear in the matching dropdown (set parts can go to anyone). Removing a name does not change records that already use it.</p>

                <form method="POST" action="{{ route('inventory.people.store') }}" class="people-add">
                    @csrf
                    <select name="type" required aria-label="Type">
                        @foreach ($personTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" maxlength="255" required placeholder="Full name, e.g. Juan D. Dela Cruz" aria-label="New name">
                    <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Add</button>
                </form>

                @foreach ($personTypes as $typeKey => $typeLabel)
                    @php $typeNames = $typeKey === 'accountable' ? $accountables : $coAccountables; @endphp
                    <h4 class="people-heading">{{ $typeLabel }} <span class="muted small">· {{ count($typeNames) }}</span></h4>
                    @if (count($typeNames))
                        <ul class="people-list">
                            @foreach ($typeNames as $personName)
                                @php
                                    $personModel = $peopleModels[$personName] ?? null;
                                    $inUse = $peopleUsage[$personName] ?? 0;
                                @endphp
                                <li>
                                    <div>
                                        <strong>{{ $personName }}</strong>
                                        <div class="muted small">{{ $inUse ? 'On '.$inUse.' '.\Illuminate\Support\Str::plural('record', $inUse) : 'Not used yet' }}</div>
                                    </div>
                                    @if ($personModel)
                                        <form method="POST" action="{{ route('inventory.people.destroy', $personModel) }}"
                                              data-confirm="Remove “{{ $personName }}” from the list?{{ $inUse ? ' Records that already use this name keep it.' : '' }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--sm" aria-label="Remove {{ $personName }}"><x-icon name="trash" /></button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="muted small">No names yet.</p>
                    @endif
                @endforeach
            </div>
        </div>
        @if (session('keep_people_open'))
            <script>document.body.classList.add('modal-open');</script>
        @endif
    @endif
@endpush
