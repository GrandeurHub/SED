<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AvatarStorage;
use Illuminate\Support\Arr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private AvatarStorage $avatars)
    {
    }

    public function index(): View
    {
        return view('accounts.index', [
            'users' => User::query()->orderBy('name')->get(),
            'roles' => User::ROLES,
        ]);
    }

    public function inactive(): View
    {
        return view('accounts.inactive', [
            'users' => User::onlyTrashed()->orderByDesc('deleted_at')->get(),
        ]);
    }

    public function restore(User $user): RedirectResponse
    {
        $user->restore();

        return back()->with('status', $user->name.' was restored and can log in again.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'confirmed', Password::min(8)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ], $this->messages());

        $user = User::create(Arr::except($validated, ['avatar']));
        $this->avatars->apply($user, $request->file('avatar'));

        return back()->with('status', 'Account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], $this->messages());

        if ($validated['role'] !== User::ROLE_SUPER_ADMIN && $this->isLastSuperAdmin($user)) {
            return back()->withErrors(['role' => 'At least one Super Administrator account must remain.']);
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update(Arr::except($validated, ['avatar', 'remove_avatar']));
        $this->avatars->apply($user, $request->file('avatar'), $request->boolean('remove_avatar'));

        return back()->with('status', 'Account updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['account' => 'You cannot delete your own account.']);
        }

        if ($this->isLastSuperAdmin($user)) {
            return back()->withErrors(['account' => 'At least one Super Administrator account must remain.']);
        }

        $user->delete();

        return back()->with('status', $user->name.' was moved to the Inactive List.');
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'email.unique' => 'That email already belongs to an account. If it was deleted, restore it from the Inactive List.',
        ];
    }

    private function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && User::query()->where('role', User::ROLE_SUPER_ADMIN)->count() <= 1;
    }
}
