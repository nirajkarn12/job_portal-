<article class="job-result-card">
    <a class="job-result-logo" href="{{ route('companies.show', ['company' => $job->company->slug]) }}" aria-label="View {{ $job->company->name }} company profile">
        @if ($job->company->logoMedia() || $job->company->logo_path)
            <img src="{{ route('companies.logo', ['company' => $job->company->slug]) }}" alt="">
        @elseif ($job->company->logo_url)
            <img src="{{ $job->company->logo_url }}" alt="">
        @else
            <span aria-hidden="true">{{ mb_substr($job->company->name, 0, 1) }}</span>
        @endif
    </a>
    <div class="job-result-main">
        <h2><a href="{{ route('jobs.show', ['job' => $job->slug]) }}">{{ $job->title }}</a></h2>
        <a class="job-company-link" href="{{ route('companies.show', ['company' => $job->company->slug]) }}">{{ $job->company->name }}</a>
        <div class="job-result-tags">
            @if ($job->category)<a href="{{ route('jobs.index', ['category' => $job->category->slug]) }}">{{ $job->category->name }}</a>@endif
            <span>{{ \Illuminate\Support\Str::headline($job->employment_type) }}</span>
            <span>{{ \Illuminate\Support\Str::headline($job->workplace_type) }}</span>
        </div>
        <p class="job-result-description">{{ \Illuminate\Support\Str::limit(trim(strip_tags($job->description)), 150) }}</p>
        <div class="job-result-footer">
            <span>{{ $job->location }}</span>
            @if ($job->salary_min || $job->salary_max)
                <span>
                    {{ $job->salary_currency }}
                    @if ($job->salary_min){{ number_format((float) $job->salary_min) }}@endif
                    @if ($job->salary_min && $job->salary_max)–@endif
                    @if ($job->salary_max){{ number_format((float) $job->salary_max) }}@endif
                </span>
            @endif
            <time datetime="{{ ($job->published_at ?? $job->created_at)->toDateString() }}">
                {{ ($job->published_at ?? $job->created_at)->diffForHumans() }}
            </time>
        </div>
    </div>
    <a class="job-card-action" href="{{ route('jobs.show', ['job' => $job->slug]) }}">View job</a>
</article>
