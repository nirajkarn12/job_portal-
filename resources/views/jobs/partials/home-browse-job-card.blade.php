<article class="home-browse-job-card">
    <a class="home-browse-job-logo" href="{{ route('companies.show', ['company' => $job->company->slug]) }}" aria-label="View {{ $job->company->name }} company profile">
        @if ($job->company->logoMedia() || $job->company->logo_path)
            <img src="{{ route('companies.logo', ['company' => $job->company->slug, 'v' => $job->company->logoMedia()?->id]) }}" alt="" loading="lazy" decoding="async">
        @elseif ($job->company->logo_url)
            <img src="{{ $job->company->logo_url }}" alt="" loading="lazy" decoding="async">
        @else
            <span aria-hidden="true">{{ mb_substr($job->company->name, 0, 1) }}</span>
        @endif
    </a>
    <div class="home-browse-job-copy">
        <h3><a href="{{ route('jobs.show', ['job' => $job->slug]) }}">{{ $job->title }}</a></h3>
        <a class="home-browse-job-company" href="{{ route('companies.show', ['company' => $job->company->slug]) }}">{{ $job->company->name }}</a>
        <div class="home-browse-job-meta">
            @if ($job->location)
                <span>{{ $job->location }}</span>
            @endif
            <span>{{ \Illuminate\Support\Str::headline($job->employment_type) }}</span>
            @if ($job->workplace_type)
                <span>{{ \Illuminate\Support\Str::headline($job->workplace_type) }}</span>
            @endif
        </div>
    </div>
    <a class="home-browse-job-arrow" href="{{ route('jobs.show', ['job' => $job->slug]) }}" aria-label="View {{ $job->title }}">→</a>
</article>
