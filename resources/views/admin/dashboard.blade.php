@extends('layouts.panel')

@section('page-title', 'Overview')

@section('panel-content')
<section class="welcome-panel">
    <div>
        <p class="eyebrow">YOUR WORKSPACE</p>
        <h2>Welcome, {{ auth()->user()->name }}</h2>
        <p>Manage employers, job vacancies, applications and candidate accounts.</p>
    </div>
    <span class="welcome-icon" aria-hidden="true">✦</span>
</section>

<section class="stats-grid" aria-label="Portal summary">
    <a class="stat-card stat-link" href="{{ route('admin.users.index') }}">
        <span class="stat-label">Registered accounts</span>
        <strong>{{ number_format($userCount) }}</strong>
        <span class="stat-hint">{{ number_format($adminCount) }} administrator accounts</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('admin.companies.index') }}">
        <span class="stat-label">Companies</span>
        <strong>{{ number_format($companyCount) }}</strong>
        <span class="stat-hint">Employer profiles</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('admin.jobs.index') }}">
        <span class="stat-label">Vacancies</span>
        <strong>{{ number_format($vacancyCount) }}</strong>
        <span class="stat-hint">{{ number_format($publishedVacancyCount) }} published</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('admin.applications.index') }}">
        <span class="stat-label">Applications</span>
        <strong>{{ number_format($applicationCount) }}</strong>
        <span class="stat-hint">Candidate submissions</span>
    </a>
</section>

<section class="dashboard-columns">
    <div class="table-card">
        <div class="section-heading">
            <div><h2>Recent vacancies</h2><p>Recently added portal listings.</p></div>
            <a class="subtle-link" href="{{ route('admin.jobs.index') }}">All vacancies</a>
        </div>
        @if ($recentJobs->isEmpty())
            <div class="empty-state">No vacancies have been created yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Title</th><th>Company</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($recentJobs as $job)
                        <tr>
                            <td class="table-name">{{ $job->title }}</td>
                            <td>{{ $job->company->name }}</td>
                            <td><span class="status-chip">{{ \Illuminate\Support\Str::headline($job->status) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="table-card">
        <div class="section-heading">
            <div><h2>Recent accounts</h2><p>Newest registered users.</p></div>
            <a class="subtle-link" href="{{ route('admin.users.index') }}">All users</a>
        </div>
        @if ($recentUsers->isEmpty())
            <div class="empty-state">No accounts have been registered yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Name</th><th>Email</th><th>Joined</th></tr></thead>
                    <tbody>
                    @foreach ($recentUsers as $user)
                        <tr>
                            <td class="table-name">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->created_at->format('M j, Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
