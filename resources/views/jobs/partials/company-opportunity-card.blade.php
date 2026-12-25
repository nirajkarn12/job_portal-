<article class="home-company-card">
    <a class="home-company-logo" href="{{ route('companies.show', ['company' => $company->slug]) }}" aria-label="View {{ $company->name }} company profile">
        @if ($company->logoMedia() || $company->logo_path)
            <img src="{{ route('companies.logo', ['company' => $company->slug, 'v' => $company->logoMedia()?->id]) }}" alt="" loading="lazy" decoding="async">
        @elseif ($company->logo_url)
            <img src="{{ $company->logo_url }}" alt="" loading="lazy" decoding="async">
        @else
            <span class="employer-logo-fallback" aria-hidden="true">{{ mb_substr($company->name, 0, 1) }}</span>
        @endif
    </a>
    <div class="home-company-copy">
        <div class="home-company-title-row">
            <a class="home-company-name" href="{{ route('companies.show', ['company' => $company->slug]) }}">{{ $company->name }}</a>
            <small>{{ $company->jobs_count }} {{ \Illuminate\Support\Str::plural('job', $company->jobs_count) }}</small>
        </div>
        @if ($company->jobs->isNotEmpty())
            <ul class="home-company-vacancies">
                @foreach ($company->jobs->take(2) as $companyJob)
                    <li><a href="{{ route('jobs.show', ['job' => $companyJob->slug]) }}">{{ $companyJob->title }}</a></li>
                @endforeach
                @if ($company->jobs_count > 2)
                    <li><a href="{{ route('companies.show', ['company' => $company->slug]) }}">+ {{ $company->jobs_count - 2 }} more openings</a></li>
                @endif
            </ul>
        @else
            <p class="home-company-no-vacancies">No current openings</p>
        @endif
    </div>
</article>
