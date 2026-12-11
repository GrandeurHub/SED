<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SED Inventory · {{ now()->format('Y-m-d') }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; font: 12px/1.4 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #111; background: #fff; }
        .bar { display: flex; gap: 8px; justify-content: flex-end; margin-bottom: 14px; }
        .bar button { font: inherit; padding: 7px 14px; border: 1px solid #1b4fd1; border-radius: 8px; background: #1b4fd1; color: #fff; cursor: pointer; }
        .bar button.ghost { background: #fff; color: #1b4fd1; }
        h1 { margin: 0 0 2px; font-size: 20px; }
        .sub { margin: 0 0 14px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; background: #eef1f7; }
        th, td { padding: 5px 7px; border: 1px solid #cfd5e2; vertical-align: top; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        .r { text-align: right; white-space: nowrap; }
        .nw { white-space: nowrap; }
        .small { color: #666; font-size: 10px; }
        .part td { background: #fafbfd; color: #333; }
        .part td:nth-child(2) { padding-left: 18px; }
        tfoot td { font-weight: 700; background: #eef1f7; }
        .empty { padding: 30px; text-align: center; color: #666; border: 1px dashed #cfd5e2; }
        @media print { body { padding: 0; } .bar { display: none; } }
    </style>
</head>
<body>
<div class="bar">
    <button type="button" class="ghost" onclick="window.close()">Close</button>
    <button type="button" onclick="window.print()">Print</button>
</div>

<h1>SED Inventory</h1>
<p class="sub">{{ $subtitle }}</p>

@if ($items->isEmpty())
    <div class="empty">No inventory records match the current filters.</div>
@else
    <table>
        <thead>
        <tr>
            <th>Barcode No.</th><th>Item</th><th>Category</th><th class="r">Qty</th><th class="r">Unit cost (₱)</th><th class="r">Total (₱)</th>
            <th>Location</th><th>Accountable</th><th>Co-Accountable</th><th>Condition</th><th>Acquired</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($items as $item)
            <tr>
                <td class="nw">{{ $item->barcode_number }}</td>
                <td>
                    <strong>{{ $item->item_name }}</strong>
                    @php $detail = collect([$item->brand_model, $item->serial_number ? 'S/N '.$item->serial_number : null])->filter()->implode(' · '); @endphp
                    @if ($detail !== '')<div class="small">{{ $detail }}</div>@endif
                </td>
                <td>{{ $item->category }}</td>
                <td class="r">{{ number_format($item->quantity) }} {{ $item->unit }}</td>
                <td class="r">{{ number_format($item->unit_cost, 2) }}</td>
                <td class="r">{{ number_format($item->total_cost, 2) }}</td>
                <td>{{ $item->location }}</td>
                <td>{{ $item->accountable }}</td>
                <td>{{ $item->co_accountable }}</td>
                <td>{{ $item->item_condition }}</td>
                <td class="nw">{{ $item->date_acquired?->format('M d, Y') }}</td>
            </tr>
            @foreach ($item->components as $component)
                <tr class="part">
                    <td></td>
                    <td>– {{ $component->name }}</td>
                    <td colspan="5"></td>
                    <td>{{ $component->accountable ?: ($item->accountable ? $item->accountable.' (same as set)' : '') }}</td>
                    <td colspan="3"></td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="3">TOTAL</td>
            <td class="r">{{ number_format($totalQuantity) }}</td>
            <td></td>
            <td class="r">{{ number_format($totalValue, 2) }}</td>
            <td colspan="5"></td>
        </tr>
        </tfoot>
    </table>
@endif

<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>
