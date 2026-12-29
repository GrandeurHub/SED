{{-- Content of the profile pop-up opened from the account lists (read only) --}}
<div class="profile">
    <x-avatar :user="$user" class="avatar avatar--lg" />
    <div class="profile__info">
        <h2>{{ $user->name }}</h2>
        <div class="muted">{{ $user->email }}</div>
        <span class="badge badge--role-{{ $user->role }}">{{ $user->roleLabel() }}</span>
        @if ($user->employment_type)<span class="badge badge--employment-{{ $user->employment_type }}">{{ $user->employment_label }}</span>@endif
        @if ($user->trashed())<span class="badge badge--danger">Inactive</span>@endif
    </div>
</div>

<dl class="profile__details">
    <div><dt>ID Number</dt><dd>{{ $idNumber ?: '—' }}</dd></div>
    <div><dt>Current Position</dt><dd>{{ $position ?: '—' }}</dd></div>
</dl>
@if ($lastContract)
    <p class="muted small">Based on the latest {{ $contractTypes[$lastContract->category] ?? 'contract' }} ({{ $lastContract->period_label }}, {{ $lastContract->year }}).</p>
@else
    <p class="muted small">No contract on record yet.</p>
@endif

@if ($contracts->count())
    <h3 class="profile__heading">Contracts <span class="muted small">· {{ $contracts->count() }}</span></h3>
    <div class="table-wrap">
        <table class="table profile__contracts">
            <thead><tr><th>Position</th><th>Duration</th></tr></thead>
            <tbody>
                @foreach ($contracts as $contract)
                    <tr>
                        <td>{{ $contract->position ?? '—' }}</td>
                        <td class="nowrap">{{ $contract->period_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
