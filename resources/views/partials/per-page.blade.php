{{-- Expects $perPage. Changes the number of rows shown in a list (10, 20, 50 or 100). --}}
<label class="per-page">
    <span>Rows per page</span>
    <select data-nav-select aria-label="Rows per page">
        @foreach (\App\Support\PerPage::options() as $option)
            <option value="{{ request()->fullUrlWithQuery(['per_page' => $option, 'page' => null]) }}" @selected($perPage === $option)>{{ $option }}</option>
        @endforeach
    </select>
</label>
