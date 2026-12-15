<div class="tabs">
    <a href="{{ route('settings.positions.index') }}" class="tab {{ request()->routeIs('settings.positions.*') ? 'is-active' : '' }}">Add Position</a>
    <a href="{{ route('settings.projects.index') }}" class="tab {{ request()->routeIs('settings.projects.*') ? 'is-active' : '' }}">Project Titles</a>
</div>
