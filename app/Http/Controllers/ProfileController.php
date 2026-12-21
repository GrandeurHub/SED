<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AvatarStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'position' => $lastContract?->position,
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

    public function avatar(User $user): StreamedResponse
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, null, ['Cache-Control' => 'private, max-age=86400'], 'inline');
    }
}
