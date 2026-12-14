<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\ServiceContractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Manage the service contractors shown in the contractor dropdown of the Contract and RFP upload form.
 * Routes are limited to Super Administrators and Administrators.
 */
class ServiceContractorController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $clean = fn (?string $value): string => trim(preg_replace('/\s+/', ' ', (string) $value) ?? '');

        $attributes = [
            'first_name' => $clean($request->input('first_name')),
            'middle_initial' => mb_strtoupper(str_replace(' ', '', $clean($request->input('middle_initial')))),
            'last_name' => $clean($request->input('last_name')),
            'id_number' => $clean($request->input('id_number')),
        ];

        $validator = Validator::make($attributes, [
            'first_name' => ['required', 'string', 'max:100'],
            'middle_initial' => ['nullable', 'string', 'max:10'],
            'last_name' => ['required', 'string', 'max:100'],
            'id_number' => [
                'required', 'string', 'max:50',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (ServiceContractor::query()->whereRaw('LOWER(id_number) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('That ID number already belongs to a service contractor.');
                    }
                },
            ],
        ], [], [
            'first_name' => 'first name',
            'middle_initial' => 'middle initial',
            'last_name' => 'last name',
            'id_number' => 'ID number',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('keep_contractors_open', true);
        }

        $contractor = ServiceContractor::create([
            ...$attributes,
            'middle_initial' => $attributes['middle_initial'] === '' ? null : $attributes['middle_initial'],
        ]);

        return back()->with('status', '“'.$contractor->full_name.'” added to the service contractors.')->with('keep_contractors_open', true);
    }

    public function destroy(ServiceContractor $serviceContractor): RedirectResponse
    {
        // Files keep the name they were filed under; they just lose the link to the removed person.
        DB::transaction(function () use ($serviceContractor) {
            Document::query()->where('service_contractor_id', $serviceContractor->id)->update(['service_contractor_id' => null]);
            $serviceContractor->delete();
        });

        return back()->with('status', '“'.$serviceContractor->full_name.'” removed. Their existing files keep the name.')->with('keep_contractors_open', true);
    }
}
