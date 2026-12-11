<?php

namespace App\Http\Controllers;

use App\Models\InventoryPerson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Manage the Accountable (Permanent Employee) and Co-Accountable (Service Contractor) lists. Routes are limited to Super Administrators and Administrators.
 */
class InventoryPersonController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $name = preg_replace('/\s+/', ' ', trim((string) $request->input('name'))) ?? '';

        $validator = Validator::make(['name' => $name, 'type' => $request->input('type')], [
            'type' => ['required', Rule::in(array_keys(InventoryPerson::TYPES))],
            'name' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (InventoryPerson::query()->whereRaw('lower(name) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('That name is already in the list.');
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->with('keep_people_open', true);
        }

        $type = $request->input('type');
        InventoryPerson::create(['name' => $name, 'type' => $type]);

        return back()->with('status', '“'.$name.'” added as '.($type === InventoryPerson::TYPE_ACCOUNTABLE ? 'Accountable (Permanent Employee)' : 'Co-Accountable (Service Contractor)').'.')->with('keep_people_open', true);
    }

    public function destroy(InventoryPerson $inventoryPerson): RedirectResponse
    {
        $inventoryPerson->delete();

        return back()->with('status', '“'.$inventoryPerson->name.'” removed from the list.')->with('keep_people_open', true);
    }
}
