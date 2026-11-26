<form class="job-search-form" method="GET" action="{{ route('jobs.index') }}" role="search">
    <label class="search-input-wrap">
        <span class="sr-only">Job title, skill, or company</span>
        <span class="search-field-icon" aria-hidden="true">⌕</span>
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Job title, skill or company">
    </label>
    <label class="search-input-wrap">
        <span class="sr-only">Location</span>
        <span class="search-field-icon" aria-hidden="true">⌖</span>
        <input name="location" value="{{ $filters['location'] ?? '' }}" placeholder="City or district">
    </label>
    <label class="search-input-wrap search-category-wrap">
        <span class="sr-only">Job category</span>
        <select name="category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <button class="job-search-submit" type="submit">Search jobs <span aria-hidden="true">→</span></button>
</form>
