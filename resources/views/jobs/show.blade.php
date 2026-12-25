@extends('layouts.public')

@section('title', $metaTitle.' | '.$websiteSettings->site_name)
@section('meta_description', $metaDescription)
@section('canonical', $canonicalUrl)
@section('robots', $robots)

@section('structured-data')
    <script type="application/ld+json">@json($jobSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@endsection

@section('content')
<a class="portal-back-link" href="{{ route('jobs.index') }}">← Browse jobs</a>
<section class="job-company-ribbon" aria-label="Hiring organization">
    <div class="job-company-ribbon-identity">
        <div class="job-company-ribbon-logo">
            @if ($job->company->logoMedia() || $job->company->logo_path)
                <img src="{{ route('companies.logo', ['company' => $job->company->slug, 'v' => $job->company->logoMedia()?->id]) }}" alt="{{ $job->company->name }} logo">
            @elseif ($job->company->logo_url)
                <img src="{{ $job->company->logo_url }}" alt="{{ $job->company->name }} logo">
            @else
                <span aria-hidden="true">{{ mb_substr($job->company->name, 0, 1) }}</span>
            @endif
        </div>
        <div>
            <p>HIRING ORGANIZATION</p>
            <a href="{{ route('companies.show', ['company' => $job->company->slug]) }}">{{ $job->company->name }}</a>
        </div>
    </div>
    <a class="job-company-ribbon-link" href="{{ route('companies.show', ['company' => $job->company->slug]) }}">Company profile <span aria-hidden="true">→</span></a>
</section>
<article class="job-detail-layout">
    <div class="job-detail-main">
        <section class="job-detail-heading">
            <div>
                <p class="portal-eyebrow">{{ $job->category?->name ?: 'JOB OPPORTUNITY' }}</p>
                <h1>{{ $job->title }}</h1>
            </div>
        </section>
        <section class="job-posting-ribbon" aria-label="Job details">
            <div class="job-posting-stats">
                <div><span>Views</span><strong>{{ number_format($job->view_count) }}</strong></div>
                <div><span>Published on</span><strong>{{ ($job->published_at ?? $job->created_at)->format('M j, Y') }}</strong></div>
                @if ($deadlineDaysRemaining !== null && $deadlineDaysRemaining < 0)
                    <span class="job-expired-chip">Expired</span>
                @else
                    @guest
                        <a class="job-save-button" href="{{ route('account.login') }}">☆ Save Job</a>
                    @else
                        @if (auth()->user()->isCandidate())
                            <form method="POST" action="{{ $isSaved ? route('jobs.unsave', ['job' => $job->slug]) : route('jobs.save', ['job' => $job->slug]) }}">
                                @csrf
                                @if ($isSaved) @method('DELETE') @endif
                                <button class="job-save-button {{ $isSaved ? 'is-saved' : '' }}" type="submit" aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
                                    {{ $isSaved ? '♥ Saved' : '☆ Save Job' }}
                                </button>
                            </form>
                        @endif
                    @endguest
                @endif
            </div>
            <div class="job-posting-highlights">
                @if ($job->category)<span>{{ $job->category->name }}</span>@endif
                @if ($job->seniority_level)<span>{{ \Illuminate\Support\Str::headline($job->seniority_level) }}</span>@endif
                <span>{{ \Illuminate\Support\Str::headline($job->employment_type) }}</span>
                <span>{{ $job->openings }} {{ \Illuminate\Support\Str::plural('vacancy', $job->openings) }}</span>
                <span>{{ $job->location }}</span>
                @if ($job->experience_required)<span>{{ $job->experience_required }}</span>@endif
                @if ($job->salary_min || $job->salary_max)
                    <span>
                        {{ $job->salary_currency === 'NPR' ? 'NRs.' : $job->salary_currency }}
                        {{ $job->salary_min ? number_format((float) $job->salary_min) : '—' }}–{{ $job->salary_max ? number_format((float) $job->salary_max) : '—' }}
                        @if ($job->salary_period) {{ \Illuminate\Support\Str::headline($job->salary_period) }} @endif
                    </span>
                @endif
            </div>
        </section>
        <section class="job-summary-ribbon" aria-labelledby="job-summary-heading">
            <p class="portal-eyebrow" id="job-summary-heading">JOB SUMMARY</p>
            <p>{{ $jobSummary }}</p>
        </section>
        <section class="job-description-panel">
            <h2>About the role</h2>
            <div class="job-markdown-content">{!! \Illuminate\Support\Str::markdown($job->description, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            @if ($job->responsibilities)
                <h2>Responsibilities</h2>
                <div class="job-markdown-content">{!! \Illuminate\Support\Str::markdown($job->responsibilities, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            @endif
            @if ($job->requirements)
                <h2>Requirements</h2>
                <div class="job-markdown-content">{!! \Illuminate\Support\Str::markdown($job->requirements, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            @endif
        </section>
        <section class="job-company-card" aria-labelledby="job-company-heading">
            <div class="job-company-card-heading">
                <div class="job-detail-company-logo">
                    @if ($job->company->logoMedia() || $job->company->logo_path)
                        <img src="{{ route('companies.logo', ['company' => $job->company->slug, 'v' => $job->company->logoMedia()?->id]) }}" alt="{{ $job->company->name }} logo">
                    @elseif ($job->company->logo_url)
                        <img src="{{ $job->company->logo_url }}" alt="{{ $job->company->name }} logo">
                    @else
                        <span aria-hidden="true">{{ mb_substr($job->company->name, 0, 1) }}</span>
                    @endif
                </div>
                <div>
                    <p class="portal-eyebrow">ABOUT THE ORGANIZATION</p>
                    <h2 id="job-company-heading">{{ $job->company->name }}</h2>
                </div>
            </div>
            @if ($job->company->description)
                <p class="job-company-description">{{ $job->company->description }}</p>
            @endif
            <dl class="job-company-details">
                @if ($job->company->address)
                    <div><dt>Address</dt><dd>{{ $job->company->address }}</dd></div>
                @endif
                @if ($job->company->location)
                    <div><dt>Location</dt><dd>{{ $job->company->location }}</dd></div>
                @endif
                @if ($job->company->email)
                    <div><dt>Email</dt><dd><a href="mailto:{{ $job->company->email }}">{{ $job->company->email }}</a></dd></div>
                @endif
                @if ($job->company->phone)
                    <div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $job->company->phone) }}">{{ $job->company->phone }}</a></dd></div>
                @endif
                @if ($job->company->website)
                    <div><dt>Website</dt><dd><a href="{{ $job->company->website }}" target="_blank" rel="noopener noreferrer">{{ $job->company->website }}</a></dd></div>
                @endif
            </dl>
        </section>
    </div>
    <aside class="job-detail-sidebar">
        <div class="job-apply-card">
            <h2>Ready to apply?</h2>
            <p>Apply with your job-seeker account, or contact the employer directly.</p>
            @if ($deadlineDaysRemaining === null || $deadlineDaysRemaining >= 0)
                @auth
                    @if (auth()->user()->isCandidate())
                        @if ($isApplied)
                            <p class="job-application-status" role="status">You have already applied for this vacancy.</p>
                            <a class="job-application-history-link" href="{{ route('admin.applications.index') }}">View my applications</a>
                        @else
                            <form method="POST" action="{{ route('admin.jobs.apply', $job) }}">
                                @csrf
                                <button class="portal-button portal-button-full" type="submit">Apply through portal <span aria-hidden="true">→</span></button>
                            </form>
                        @endif
                    @else
                        <p class="job-application-status">A job-seeker account is required to apply through the portal.</p>
                    @endif
                @else
                    <a class="portal-button portal-button-full" href="{{ route('account.login') }}">Login to apply <span aria-hidden="true">→</span></a>
                @endauth
                @if ($job->company->email)
                    <a class="job-application-history-link job-direct-apply-link" href="mailto:{{ $job->company->email }}?subject={{ rawurlencode('Job application: '.$job->title) }}">Apply by email <span aria-hidden="true">→</span></a>
                @elseif ($job->company->website)
                    <a class="job-application-history-link job-direct-apply-link" href="{{ $job->company->website }}" target="_blank" rel="noopener noreferrer">Apply on company website <span aria-hidden="true">↗</span></a>
                @else
                    <a class="job-application-history-link job-direct-apply-link" href="{{ route('companies.show', ['company' => $job->company->slug]) }}">Contact employer <span aria-hidden="true">→</span></a>
                @endif
                @if ($deadlineDaysRemaining === 0)
                    <p class="job-application-deadline">Today is the last day to apply ({{ $job->application_deadline->format('M j, Y') }}).</p>
                @elseif ($deadlineDaysRemaining !== null)
                    @php($weeksRemaining = intdiv($deadlineDaysRemaining, 7))
                    @php($extraDaysRemaining = $deadlineDaysRemaining % 7)
                    <p class="job-application-deadline">
                        {{ $deadlineDaysRemaining }} {{ \Illuminate\Support\Str::plural('day', $deadlineDaysRemaining) }} left to apply
                        @if ($weeksRemaining > 0)
                            ({{ $weeksRemaining }} {{ \Illuminate\Support\Str::plural('week', $weeksRemaining) }}@if ($extraDaysRemaining > 0), {{ $extraDaysRemaining }} {{ \Illuminate\Support\Str::plural('day', $extraDaysRemaining) }}@endif)
                        @endif
                        · Apply by {{ $job->application_deadline->format('M j, Y') }}.
                    </p>
                @endif
            @else
                <p class="job-application-deadline is-expired" role="status">Applications are closed. The deadline passed on {{ $job->application_deadline->format('M j, Y') }}.</p>
            @endif
        </div>
        <div class="job-facts-card">
            <h2>Job overview</h2>
            <dl>
                <div><dt>Location</dt><dd>{{ $job->location }}</dd></div>
                <div><dt>Employment</dt><dd>{{ \Illuminate\Support\Str::headline($job->employment_type) }}</dd></div>
                <div><dt>Workplace</dt><dd>{{ \Illuminate\Support\Str::headline($job->workplace_type) }}</dd></div>
                <div><dt>Open positions</dt><dd>{{ $job->openings }}</dd></div>
                @if ($job->seniority_level)<div><dt>Job level</dt><dd>{{ \Illuminate\Support\Str::headline($job->seniority_level) }}</dd></div>@endif
                @if ($job->experience_required)<div><dt>Experience</dt><dd>{{ $job->experience_required }}</dd></div>@endif
                @if ($job->salary_min || $job->salary_max)
                    <div><dt>Salary range</dt><dd>{{ $job->salary_currency === 'NPR' ? 'NRs.' : $job->salary_currency }} {{ $job->salary_min ? number_format((float) $job->salary_min) : '—' }} – {{ $job->salary_max ? number_format((float) $job->salary_max) : '—' }} @if ($job->salary_period) {{ \Illuminate\Support\Str::headline($job->salary_period) }} @endif</dd></div>
                @endif
            </dl>
        </div>
        @if ($similarJobs->isNotEmpty())
            <section class="job-similar-card" aria-labelledby="similar-jobs-heading">
                <h2 id="similar-jobs-heading">Similar jobs</h2>
                <div class="job-similar-list">
                    @foreach ($similarJobs as $similarJob)
                        <a class="job-similar-item" href="{{ route('jobs.show', ['job' => $similarJob->slug]) }}">
                            <strong>{{ $similarJob->title }}</strong>
                            <span>{{ $similarJob->company->name }}</span>
                            <small>{{ $similarJob->location }} · {{ \Illuminate\Support\Str::headline($similarJob->employment_type) }}</small>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </aside>
</article>
@endsection
