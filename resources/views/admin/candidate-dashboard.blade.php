@extends('layouts.panel')

@section('page-title', 'Job seeker overview')

@section('panel-content')
<section class="welcome-panel">
    <div>
        <p class="eyebrow">JOB SEEKER WORKSPACE</p>
        <h2>Welcome, {{ auth()->user()->name }}</h2>
        <p>Browse current opportunities, apply, and keep track of your applications.</p>
    </div>
    <div class="dashboard-actions">
        <a class="secondary-link" href="{{ route('account.career-passport') }}">Career Passport</a>
        <a class="primary-link" href="{{ route('admin.jobs.index') }}">Browse jobs</a>
    </div>
</section>

<section class="stats-grid" aria-label="Job seeker summary">
    <a class="stat-card stat-link" href="{{ route('admin.applications.index') }}">
        <span class="stat-label">Applications</span>
        <strong>{{ number_format($applications->count()) }}</strong>
        <span class="stat-hint">Recent applications</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('admin.jobs.index') }}">
        <span class="stat-label">Saved jobs</span>
        <strong>{{ number_format($savedJobs->count()) }}</strong>
        <span class="stat-hint">Return to jobs you saved</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('account.profile.edit') }}">
        <span class="stat-label">Profile</span>
        <strong>Edit</strong>
        <span class="stat-hint">Keep your information current</span>
    </a>
</section>

<section class="table-card">
    <div class="section-heading">
        <div><h2>Recent applications</h2><p>Track the status of your submissions.</p></div>
        <a class="subtle-link" href="{{ route('admin.applications.index') }}">All applications</a>
    </div>
    @if ($applications->isEmpty())
        <div class="empty-state">You have not applied to any jobs yet.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Vacancy</th><th>Company</th><th>Status</th><th>Applied</th></tr></thead>
                <tbody>
                @foreach ($applications as $application)
                    <tr>
                        <td class="table-name">{{ $application->job->title }}</td>
                        <td>{{ $application->job->company->name }}</td>
                        <td><span class="status-chip">{{ \Illuminate\Support\Str::headline($application->status) }}</span></td>
                        <td>{{ $application->submitted_at?->format('M j, Y') ?: '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="table-card">
    <div class="section-heading">
        <div><h2>Saved jobs</h2><p>Opportunities you bookmarked from the public job board.</p></div>
        <a class="subtle-link" href="{{ route('admin.jobs.index') }}">Browse jobs</a>
    </div>
    @if ($savedJobs->isEmpty())
        <div class="empty-state">You have not saved any jobs yet.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Vacancy</th><th>Company</th><th>Location</th><th>Actions</th></tr></thead>
                <tbody>
                @foreach ($savedJobs as $job)
                    <tr>
                        <td class="table-name">{{ $job->title }}</td>
                        <td>{{ $job->company->name }}</td>
                        <td>{{ $job->location }}</td>
                        <td><a class="text-button" href="{{ route('jobs.show', ['job' => $job->slug]) }}">View</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
