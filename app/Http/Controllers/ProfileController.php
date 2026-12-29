<?php

namespace App\Http\Controllers;

use App\Models\ContractPosition;
use App\Models\User;
use App\Services\AvatarStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(private AvatarStorage $avatars)
    {
    }

    public function show(Request $request): View
    {
        $user = $request->user();
        $lastContract = $user->lastContract();

        return view('profile.show', [
            'user' => $user,
            'lastContract' => $lastContract,
            // ID number and position come from the latest contract; the account's own ID number is used if there is none.
            'idNumber' => $lastContract?->contractor_id_number ?: $user->id_number,
            'position' => $user->currentPosition(),
            // Administrators can set the position by hand while their account has no uploaded contract.
            'canEditPosition' => $user->canManageFiles() && ! $user->hasUploadedContract(),
            'positions' => collect(ContractPosition::names())->push($user->position)->filter()->unique()->values()->all(),
            'contractTypes' => config('sed.contract_types'),
            'contracts' => $user->contractHistory(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        if (! $request->hasFile('avatar') && ! $request->boolean('remove_avatar')) {
            return back()->withErrors(['avatar' => 'Choose a photo to upload first.']);
        }

        $this->avatars->apply($request->user(), $request->file('avatar'), $request->boolean('remove_avatar'));

        return back()->with('status', $request->hasFile('avatar') ? 'Profile photo updated.' : 'Profile photo removed.');
    }

    public function updatePosition(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user->hasUploadedContract(), 403, 'The position of this account comes from its uploaded contract.');

        $validated = $request->validate([
            // The positions encoded in Settings > Add Position (a position already saved on the account stays allowed).
            'position' => ['nullable', 'string', Rule::in(array_filter([...ContractPosition::names(), $user->position]))],
        ]);

        $user->update(['position' => $validated['position'] ?? null]);

        return back()->with('status', 'Current position updated.');
    }

    public function avatar(Request $request, User $user): StreamedResponse
    {
        $path = $this->avatars->pathFor($user, $request->integer('s') ?: null);

        abort_unless($path !== null, 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400'], 'inline');
    }
}
