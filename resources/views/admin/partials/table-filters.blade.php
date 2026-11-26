<form class="media-filter admin-table-filters" method="GET" action="{{ route($routeName.'.index') }}">
    <label for="table-search">Search
        <input id="table-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search records">
    </label>
    @foreach (($filterOptions ?? []) as $field => $filter)
        <label for="table-filter-{{ $field }}">{{ $filter['label'] }}
            <select id="table-filter-{{ $field }}" name="{{ $field }}">
                <option value="">All {{ strtolower($filter['label']) }}</option>
                @foreach ($filter['options'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters[$field] ?? '') === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
    <label for="table-sort">Sort by
        <select id="table-sort" name="sort">
            @foreach (($sortOptions ?? []) as $value => $label)
                <option value="{{ $value }}" @selected(($filters['sort'] ?? array_key_first($sortOptions ?? [])) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label for="table-direction">Order
        <select id="table-direction" name="direction">
            <option value="asc" @selected(($filters['direction'] ?? 'desc') === 'asc')>Ascending</option>
            <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Descending</option>
        </select>
    </label>
    <label for="table-per-page">Rows
        <select id="table-per-page" name="per_page">
            @foreach ([15, 25, 50, 100] as $pageSize)
                <option value="{{ $pageSize }}" @selected((int) ($filters['per_page'] ?? 15) === $pageSize)>{{ $pageSize }}</option>
            @endforeach
        </select>
    </label>
    <button class="primary-button" type="submit">Apply</button>
    @if (request()->query())
        <a class="text-button" href="{{ route($routeName.'.index') }}">Clear</a>
    @endif
</form>
