<form class="job-search-form" method="GET" action="{{ route('jobs.index') }}" role="search">
    @if (!empty($filters['salary_active']))
        <input type="hidden" name="salary_min" value="{{ $filters['salary_min'] }}">
        <input type="hidden" name="salary_max" value="{{ $filters['salary_max'] }}">
    @endif
    @foreach (($filters['employment_types'] ?? []) as $employmentType)
        <input type="hidden" name="employment_types[]" value="{{ $employmentType }}">
    @endforeach
    @foreach (($filters['workplace_types'] ?? []) as $workplaceType)
        <input type="hidden" name="workplace_types[]" value="{{ $workplaceType }}">
    @endforeach
    @foreach (($filters['locations'] ?? []) as $jobLocation)
        <input type="hidden" name="locations[]" value="{{ $jobLocation }}">
    @endforeach
    @if (!empty($filters['seniority_level']))
        <input type="hidden" name="seniority_level" value="{{ $filters['seniority_level'] }}">
    @endif
    @if (!empty($filters['experience_required']))
        <input type="hidden" name="experience_required" value="{{ $filters['experience_required'] }}">
    @endif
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
