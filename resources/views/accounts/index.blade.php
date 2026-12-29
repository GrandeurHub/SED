@extends('layouts.app')
@section('title', 'Account Management')

@section('content')
    <div class="page-head">
        <div><h1>Account Management</h1><p class="muted">Create, update and delete system accounts. Click a name to see that person's profile. Deleted accounts go to Inactive accounts.</p></div>
        <button type="button" class="btn btn--primary" data-resource-create="account-modal"><x-icon name="plus" /> New account</button>
    </div>

    <div class="tabs">
        <a href="{{ route('accounts.index') }}" class="tab is-active">Active Accounts</a>
        <a href="{{ route('accounts.inactive') }}" class="tab tab--danger">Inactive accounts</a>
    </div>

    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sortable column="id" label="ID No." default="role" default-direction="asc" /></th>
                        <th><x-sortable column="name" label="Name" default="role" default-direction="asc" /></th>
                        <th><x-sortable column="email" label="Email" default="role" default-direction="asc" /></th>
                        <th><x-sortable column="role" label="Role" default="role" default-direction="asc" /></th>
                        <th><x-sortable column="employment" label="Employment" default="role" default-direction="asc" /></th>
                        <th>Projects</th>
                        <th><x-sortable column="created" label="Created" default="role" default-direction="asc" /></th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="nowrap">{{ $user->id_number ?: '—' }}</td>
                        <td><div class="file-cell"><x-avatar :user="$user" /><button type="button" class="link-btn file-title" data-account-profile="{{ route('accounts.profile', $user) }}" title="View profile">{{ $user->name }}</button>@if ($user->is(auth()->user()))<span class="badge badge--in-use">You</span>@endif</div></td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge badge--role-{{ $user->role }}">{{ $user->roleLabel() }}</span></td>
                        <td>
                            @if ($user->employment_type)
                                <span class="badge badge--employment-{{ $user->employment_type }}">{{ $user->employment_label }}</span>
                            @else
                                <span class="muted small">Not set</span>
                            @endif
                        </td>
                        <td>
                            @if ($user->isSuperAdmin())
                                <span class="muted small">All projects</span>
                            @else
                                @php $assigned = $user->projectAccess->pluck('project_code')->all(); @endphp
                                @forelse (array_keys($projectTitles) as $projectCode)
                                    @if (in_array($projectCode, $assigned, true))<span class="badge badge--project">{{ $projectCode }}</span>@endif
                                @empty
                                @endforelse
                                @if ($assigned === [])<span class="muted small">None assigned</span>@endif
                            @endif
                        </td>
                        <td class="nowrap">{{ $user->created_at->format('M d, Y') }}</td>
                        <td>
                            @if (! auth()->user()->canManageAccount($user))
                                <span class="muted small">View only</span>
                            @else
                            <div class="actions">
                                <button type="button" class="btn btn--ghost btn--sm" data-resource-edit="account-modal"
                                        data-record="{{ json_encode(['id' => $user->id, 'first_name' => $user->first_name, 'middle_name' => $user->middle_name, 'last_name' => $user->last_name, 'id_number' => $user->id_number, 'email' => $user->email, 'role' => $user->role, 'employment_type' => $user->employment_type, 'position' => $user->position, 'has_contract' => $user->hasUploadedContract(), 'avatar_url' => $user->avatar_path ? route('avatars.show', $user).'?s=256&v='.$user->updated_at?->timestamp : null, 'initials' => $user->initials(), 'projects' => $user->projectAccess->pluck('project_code')->all()]) }}">
                                    <x-icon name="edit" /> Edit
                                </button>
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('accounts.destroy', $user) }}" data-confirm="Move {{ $user->name }} to Inactive accounts? They will not be able to log in until restored.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger btn--sm" aria-label="Delete"><x-icon name="trash" /></button>
                                    </form>
                                @endunless
                            </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('modals')
    @include('accounts._profile-modal')
    <div class="modal" id="account-modal" hidden>
        <div class="modal__backdrop" data-modal-close></div>
        <div class="modal__dialog" role="dialog" aria-modal="true">
            <div class="modal__head">
                <h3 data-modal-title>New account</h3>
                <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
            </div>
            <form method="POST" action="{{ route('accounts.store') }}" enctype="multipart/form-data" class="form" data-resource-form
                  data-store-url="{{ route('accounts.store') }}" data-update-base="{{ url('accounts') }}"
                  data-create-title="New account" data-edit-title="Edit account">
                @csrf
                <input type="hidden" name="_method" value="PUT" disabled>
                <div class="form__row">
                    <label class="field"><span>First name</span><input type="text" name="first_name" required maxlength="100" autocomplete="off"></label>
                    <label class="field"><span>Middle name</span><input type="text" name="middle_name" maxlength="100" autocomplete="off"></label>
                </div>
                <div class="form__row">
                    <label class="field"><span>Last name</span><input type="text" name="last_name" required maxlength="100" autocomplete="off"></label>
                    <label class="field"><span>ID number</span><input type="text" name="id_number" maxlength="50" autocomplete="off" placeholder="e.g. 21-0126"></label>
                </div>
                <p class="muted small">An account with an ID number can be chosen as the service contractor when adding a Contract or an RFP. The ID number must be unique.</p>
                <label class="field"><span>Email</span><input type="email" name="email" required maxlength="255" autocomplete="off"></label>
                <label class="field"><span>Role</span>
                    <select name="role" required>
                        @foreach ($roles as $roleKey => $roleLabel)
                            <option value="{{ $roleKey }}" @selected($roleKey === 'user')>{{ $roleLabel }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field"><span>Employment type</span>
                    <select name="employment_type">
                        <option value="">— Not set —</option>
                        @foreach (\App\Models\User::EMPLOYMENT_TYPES as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <small class="muted">In Inventory, Permanent Employees are listed under Accountable and Contract of Service under Co-Accountable. The name is saved on a record when it is chosen, so changing an account later does not change records already made.</small>
                </label>
                <label class="field"><span>Current position</span>
                    <select name="position">
                        <option value="">— Not set —</option>
                        @foreach ($positions as $positionOption)
                            <option value="{{ $positionOption }}">{{ $positionOption }}</option>
                        @endforeach
                    </select>
                    <small class="muted" data-position-hint hidden>This account has an uploaded contract, so its position comes from the latest contract.</small>
                    @if (empty($positions))<small class="muted">No positions yet. Add them under Settings → Add Position.</small>@endif
                </label>
                <fieldset class="project-access" data-project-access>
                    <legend>Project access</legend>
                    <p class="muted small">Choose the projects this account can open. Super Administrators can always open every project.</p>
                    @foreach ($projectTitles as $projectCode => $projectName)
                        <label class="check"><input type="checkbox" name="projects[]" value="{{ $projectCode }}"> <span>{{ $projectCode }} | {{ $projectName }}</span></label>
                    @endforeach
                </fieldset>
                <div class="form__row">
                    <label class="field"><span>Password <small class="muted" data-password-hint></small></span><input type="password" name="password" minlength="8" autocomplete="new-password" data-required-on-create pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}" title="At least 8 characters with uppercase and lowercase letters, a number and a special symbol"></label>
                    <label class="field"><span>Confirm password</span><input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" data-required-on-create></label>
                </div>
                <div class="field photo-field" data-photo-field>
                    <span>Profile photo <small class="muted">(JPG, PNG, WebP or GIF, up to 2 MB)</small></span>
                    <div class="photo-field__row">
                        <img class="avatar avatar--lg photo-field__preview" data-photo-image alt="" hidden>
                        <span class="avatar avatar--lg photo-field__preview" data-photo-initials>?</span>
                        <div class="photo-field__actions">
                            <label class="btn btn--ghost btn--sm photo-field__choose">
                                <x-icon name="camera" /> <span data-photo-choose-label>Choose photo</span>
                                <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif" data-crop-avatar>
                            </label>
                            <button type="button" class="btn btn--ghost btn--sm" data-photo-remove hidden><x-icon name="trash" /> <span data-photo-remove-label>Remove photo</span></button>
                            <input type="hidden" name="remove_avatar" value="" data-photo-remove-input>
                            <small class="muted" data-photo-status>You crop the picture after choosing it.</small>
                        </div>
                    </div>
                </div>
                <p class="muted small">Password: at least 8 characters with uppercase and lowercase letters, a number and a special symbol (for example ! @ # $). When editing, leave it blank to keep the current one.</p>
                <div class="modal__foot">
                    <button type="button" class="btn btn--ghost" data-modal-close>Cancel</button>
                    <button type="submit" class="btn btn--primary">Save</button>
                </div>
            </form>
        </div>
    </div>
@endpush
