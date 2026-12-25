@php($isCandidate = auth()->user()?->isCandidate() ?? false)
@php($isApplied = $isCandidate && in_array((int) $job->id, $appliedJobIds ?? [], true))
@php($isSaved = $isCandidate && in_array((int) $job->id, $savedJobIds ?? [], true))

<article class="job-result-card">
    <a class="job-result-logo" href="{{ route('companies.show', ['company' => $job->company->slug]) }}" aria-label="View {{ $job->company->name }} company profile">
        @if ($job->company->logoMedia() || $job->company->logo_path)
            <img src="{{ route('companies.logo', ['company' => $job->company->slug, 'v' => $job->company->logoMedia()?->id]) }}" alt="" loading="lazy" decoding="async">
        @elseif ($job->company->logo_url)
            <img src="{{ $job->company->logo_url }}" alt="" loading="lazy" decoding="async">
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
            @unless ($compactActions ?? false)
                <span>{{ \Illuminate\Support\Str::headline($job->workplace_type) }}</span>
            @endunless
        </div>
        @unless ($compactActions ?? false)
            <p class="job-result-description">{{ \Illuminate\Support\Str::limit(trim(strip_tags($job->description)), 150) }}</p>
        @endunless
        <div class="job-result-footer">
            <span>{{ $job->location }}</span>
            @if (!($compactActions ?? false) && ($job->salary_min || $job->salary_max))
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
    <div class="job-card-actions">
        @if ($compactActions ?? false)
            <a class="job-card-icon-action" href="{{ route('jobs.show', ['job' => $job->slug]) }}" aria-label="View {{ $job->title }}" title="View job">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
            </a>
            @if ($isCandidate)
                @if ($isApplied)
                    <span class="job-card-icon-action is-complete" role="status" aria-label="Already applied for {{ $job->title }}" title="Already applied">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                    </span>
                @else
                    <form method="POST" action="{{ route('admin.jobs.apply', $job) }}">
                        @csrf
                        <button class="job-card-icon-action" type="submit" aria-label="Apply for {{ $job->title }}" title="Apply">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="13" rx="2"></rect><path d="M8 8V6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18M10 13v2h4v-2"></path></svg>
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ $isSaved ? route('jobs.unsave', ['job' => $job->slug]) : route('jobs.save', ['job' => $job->slug]) }}">
                    @csrf
                    @if ($isSaved) @method('DELETE') @endif
                    <button class="job-card-icon-action {{ $isSaved ? 'is-active' : '' }}" type="submit" aria-label="{{ $isSaved ? 'Remove saved job' : 'Save job' }}: {{ $job->title }}" title="{{ $isSaved ? 'Remove saved job' : 'Save job' }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
                        <svg viewBox="0 0 24 24" fill="{{ $isSaved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h12v17l-6-4-6 4V4Z"></path></svg>
                    </button>
                </form>
            @elseif (auth()->guest())
                <a class="job-card-icon-action" href="{{ route('account.login') }}" aria-label="Sign in to apply for {{ $job->title }}" title="Sign in to apply">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="13" rx="2"></rect><path d="M8 8V6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18M10 13v2h4v-2"></path></svg>
                </a>
                <a class="job-card-icon-action" href="{{ route('account.login') }}" aria-label="Sign in to save {{ $job->title }}" title="Sign in to save">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h12v17l-6-4-6 4V4Z"></path></svg>
                </a>
            @else
                <span class="job-card-icon-action is-unavailable" role="status" aria-label="Job seeker account required" title="Job seeker account required">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg>
                </span>
            @endif
        @else
            <a class="job-card-action" href="{{ route('jobs.show', ['job' => $job->slug]) }}">View job</a>
            @if ($isCandidate)
                @if ($isApplied)
                    <span class="job-card-status" role="status">Applied</span>
                @else
                    <form method="POST" action="{{ route('admin.jobs.apply', $job) }}">
                        @csrf
                        <button class="job-card-action job-card-action-button" type="submit">Apply</button>
                    </form>
                @endif
                <form method="POST" action="{{ $isSaved ? route('jobs.unsave', ['job' => $job->slug]) : route('jobs.save', ['job' => $job->slug]) }}">
                    @csrf
                    @if ($isSaved) @method('DELETE') @endif
                    <button class="job-card-action job-card-action-button {{ $isSaved ? 'is-saved' : '' }}" type="submit" aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
                        {{ $isSaved ? 'Saved' : 'Save' }}
                    </button>
                </form>
            @elseif (auth()->guest())
                <a class="job-card-action" href="{{ route('account.login') }}">Login to apply</a>
                <a class="job-card-action" href="{{ route('account.login') }}">Login to save</a>
            @else
                <span class="job-card-status">Job seeker account required</span>
            @endif
        @endif
    </div>
</article>
