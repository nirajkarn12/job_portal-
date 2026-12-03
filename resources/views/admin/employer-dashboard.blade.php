@extends('layouts.panel')

@section('page-title', 'Employer overview')

@section('panel-content')
<section class="welcome-panel">
    <div>
        <p class="eyebrow">EMPLOYER WORKSPACE</p>
        <h2>Welcome, {{ auth()->user()->name }}</h2>
        @if ($company)
            <p>{{ $company->name }} · {{ $company->is_active ? 'Approved company' : 'Company pending approval' }}</p>
        @else
            <p>Link a company profile to start managing vacancies.</p>
        @endif
    </div>
    <a class="primary-link" href="{{ route('admin.jobs.create') }}">Add vacancy</a>
</section>

<section class="stats-grid" aria-label="Employer summary">
    <a class="stat-card stat-link" href="{{ route('admin.jobs.index') }}">
        <span class="stat-label">My vacancies</span>
        <strong>{{ number_format($jobCount) }}</strong>
        <span class="stat-hint">{{ number_format($publishedJobCount) }} published</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('admin.applications.index') }}">
        <span class="stat-label">Applications</span>
        <strong>{{ number_format($applicationCount) }}</strong>
        <span class="stat-hint">Submissions to your vacancies</span>
    </a>
    <a class="stat-card stat-link" href="{{ route('account.profile.edit') }}">
        <span class="stat-label">Company profile</span>
        <strong>{{ $company ? 'Edit' : 'Set up' }}</strong>
        <span class="stat-hint">Update company details</span>
    </a>
</section>

<section class="table-card">
    <div class="section-heading">
        <div><h2>Recent vacancies</h2><p>Only your company’s vacancies are shown here.</p></div>
        <a class="subtle-link" href="{{ route('admin.jobs.index') }}">All my vacancies</a>
    </div>
    @if ($recentJobs->isEmpty())
        <div class="empty-state">You have not added any vacancies yet.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Title</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                @foreach ($recentJobs as $job)
                    <tr>
                        <td class="table-name">{{ $job->title }}</td>
                        <td><span class="status-chip">{{ \Illuminate\Support\Str::headline($job->status) }}</span></td>
                        <td>{{ $job->created_at->format('M j, Y') }}</td>
                        <td><a class="text-button" href="{{ route('admin.jobs.edit', $job) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
