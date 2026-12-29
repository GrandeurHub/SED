<?php

namespace App\Http\Controllers;

use App\Models\ContractPosition;
use App\Models\Document;
use App\Models\Project;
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

    public function index(Request $request): View
    {
        $sort = (string) $request->query('sort', '');
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $users = User::query()->with('projectAccess');

        // The list can be sorted by clicking the column headers. Without one it is by role:
        // Super Administrators first, then Administrators, then Users (each group A–Z by last name).
        switch ($sort) {
            case 'id':
                // Accounts without an ID number always stay at the bottom.
                $users->orderByRaw("CASE WHEN id_number IS NULL OR id_number = '' THEN 1 ELSE 0 END")
                    ->orderByRaw('LOWER(id_number) '.$direction);
                break;
            case 'email':
                $users->orderByRaw('LOWER(email) '.$direction);
                break;
            case 'role':
                $users->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END ".$direction);
                break;
            case 'employment':
                // Accounts without an employment type always stay at the bottom.
                $users->orderByRaw("CASE employment_type WHEN 'permanent' THEN 1 WHEN 'contract_of_service' THEN 2 ELSE 3 END ".$direction);
                break;
            case 'created':
                $users->orderBy('created_at', $direction);
                break;
            case 'name':
                $users->orderByRaw('LOWER(last_name) '.$direction)->orderByRaw('LOWER(first_name) '.$direction);
                break;
            default:
                $users->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END");
        }

        $users->orderByRaw('LOWER(last_name)')->orderByRaw('LOWER(first_name)')->orderBy('name');

        return view('accounts.index', [
            'users' => $users->get(),
            'roles' => $request->user()->assignableRoles(),
            'projectTitles' => Project::titles(),
            'positions' => ContractPosition::names(),
        ]);
    }

    public function inactive(): View
    {
        return view('accounts.inactive', [
            'users' => User::onlyTrashed()->orderByDesc('deleted_at')->get(),
        ]);
    }

    /**
     * The profile of an account, as the content of the pop-up in the account lists.
     */
    public function profile(User $user): View
    {
        $lastContract = $user->lastContract();

        return view('accounts._profile', [
            'user' => $user,
            'lastContract' => $lastContract,
            'idNumber' => $lastContract?->contractor_id_number ?: $user->id_number,
            'position' => $user->currentPosition(),
            'contractTypes' => config('sed.contract_types'),
            'contracts' => $user->contractHistory(),
        ]);
    }

    public function restore(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canManageAccount($user), 403, 'Only a Super Administrator can restore a Super Administrator account.');

        $user->restore();

        return back()->with('status', $user->name.' was restored and can log in again.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            ...$this->nameRules(),
            'id_number' => ['nullable', 'string', 'max:50', 'unique:users,id_number'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys($request->user()->assignableRoles()))],
            'employment_type' => ['nullable', Rule::in(array_keys(User::EMPLOYMENT_TYPES))],
            'position' => ['nullable', 'string', Rule::in(ContractPosition::names())],
            'password' => ['required', 'confirmed', $this->passwordRule()],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            ...$this->projectRules(),
        ], $this->messages());

        $user = User::create(Arr::except($this->tidy($validated), ['avatar', 'projects']));
        $this->avatars->apply($user, $request->file('avatar'));
        $this->syncProjects($user, $validated['projects'] ?? []);

        return back()->with('status', 'Account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canManageAccount($user), 403, 'Only a Super Administrator can change a Super Administrator account.');

        $validated = $request->validate([
            ...$this->nameRules(),
            'id_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'id_number')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys($request->user()->assignableRoles()))],
            'employment_type' => ['nullable', Rule::in(array_keys(User::EMPLOYMENT_TYPES))],
            // The positions encoded in Settings > Add Position (a position already saved on the account stays allowed).
            'position' => ['nullable', 'string', Rule::in(array_filter([...ContractPosition::names(), $user->position]))],
            'password' => ['nullable', 'confirmed', $this->passwordRule()],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            ...$this->projectRules(),
        ], $this->messages());

        if ($validated['role'] !== User::ROLE_SUPER_ADMIN && $this->isLastSuperAdmin($user)) {
            return back()->withErrors(['role' => 'At least one Super Administrator account must remain.']);
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        // An account with an uploaded contract takes its position from that contract.
        if ($user->hasUploadedContract()) {
            unset($validated['position']);
        }

        $user->update(Arr::except($this->tidy($validated), ['avatar', 'remove_avatar', 'projects']));
        $this->avatars->apply($user, $request->file('avatar'), $request->boolean('remove_avatar'));
        $this->syncProjects($user, $validated['projects'] ?? []);

        // Contract files keep a copy of the contractor's name and ID number: keep it in step with the account.
        Document::query()->where('contractor_user_id', $user->id)->update([
            'contractor_name' => $user->contractor_name,
            'contractor_id_number' => $user->id_number,
        ]);

        return back()->with('status', 'Account updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canManageAccount($user), 403, 'Only a Super Administrator can delete a Super Administrator account.');

        if ($user->is($request->user())) {
            return back()->withErrors(['account' => 'You cannot delete your own account.']);
        }

        if ($this->isLastSuperAdmin($user)) {
            return back()->withErrors(['account' => 'At least one Super Administrator account must remain.']);
        }

        $user->delete();

        return back()->with('status', $user->name.' was moved to Inactive accounts.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function nameRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Collapse extra spaces and store an empty middle name / ID number as null.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function tidy(array $validated): array
    {
        foreach (['first_name', 'middle_name', 'last_name', 'id_number'] as $field) {
            if (array_key_exists($field, $validated)) {
                $value = trim((string) preg_replace('/\s+/', ' ', (string) $validated[$field]));
                $validated[$field] = $value === '' ? null : $value;
            }
        }

        return $validated;
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        $passwordMessage = 'The password must be at least 8 characters and include uppercase and lowercase letters, a number and a special symbol (for example ! @ # $).';

        return [
            'password.min' => $passwordMessage,
            'password.letters' => $passwordMessage,
            'password.mixed' => $passwordMessage,
            'password.numbers' => $passwordMessage,
            'password.symbols' => $passwordMessage,
            'id_number.unique' => 'That ID number already belongs to another account.',
            'email.unique' => 'That email already belongs to an account. If it was deleted, restore it from Inactive accounts.',
            'role.in' => 'You cannot give an account that role. Only a Super Administrator can create or promote a Super Administrator.',
        ];
    }

    /** At least 8 characters with uppercase and lowercase letters, numbers and special symbols. */
    private function passwordRule(): Password
    {
        return Password::min(8)->mixedCase()->numbers()->symbols();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function projectRules(): array
    {
        return [
            'projects' => ['nullable', 'array'],
            'projects.*' => ['string', Rule::in(array_keys(Project::titles()))],
        ];
    }

    /**
     * Save the projects an Administrator or User can open. Super Administrators can always open every project,
     * so nothing is stored for them.
     *
     * @param  array<int, string>  $codes
     */
    private function syncProjects(User $user, array $codes): void
    {
        $user->projectAccess()->delete();

        if ($user->isSuperAdmin()) {
            return;
        }

        foreach (array_values(array_unique($codes)) as $code) {
            $user->projectAccess()->create(['project_code' => $code]);
        }
    }

    private function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && User::query()->where('role', User::ROLE_SUPER_ADMIN)->count() <= 1;
    }
}
