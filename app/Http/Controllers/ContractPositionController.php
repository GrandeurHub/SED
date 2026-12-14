<?php

namespace App\Http\Controllers;

use App\Models\ContractPosition;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Settings › Add Position: the Position dropdown of the Contract and RFP upload form.
 * Routes are limited to Super Administrators and Administrators.
 */
class ContractPositionController extends Controller
{
    public function index(): View
    {
        return view('settings.positions', [
            'positions' => ContractPosition::query()->orderByRaw('LOWER(name)')->get(),
            'usage' => Document::query()
                ->where('module', Document::MODULE_CONTRACT)
                ->whereNotNull('position')
                ->selectRaw('position, count(*) as total')
                ->groupBy('position')
                ->pluck('total', 'position'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name')) ?? '');

        $validator = Validator::make(['name' => $name], [
            'name' => [
                'required', 'string', 'max:100',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (ContractPosition::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('That position is already in the list.');
                    }
                },
            ],
        ], [], ['name' => 'position']);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        ContractPosition::create(['name' => $name]);

        return back()->with('status', '“'.$name.'” added to the positions.');
    }

    public function destroy(ContractPosition $contractPosition): RedirectResponse
    {
        $contractPosition->delete();

        return back()->with('status', '“'.$contractPosition->name.'” removed from the positions. Existing files keep it.');
    }
}
