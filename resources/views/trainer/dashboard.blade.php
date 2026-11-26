@extends('layouts.panel')

@section('page-title', 'Trainer workspace')

@section('panel-content')
<div class="page-toolbar">
    <div>
        <h2>Welcome, {{ $trainer->name }}</h2>
        <p>Manage your own trainings and profile. Other portal records are not accessible from this workspace.</p>
    </div>
    <a class="primary-link" href="{{ route('trainer.trainings.create') }}">Add training</a>
</div>

<div class="dashboard-columns">
    <section class="table-card dashboard-stat-card">
        <p class="eyebrow">YOUR TRAININGS</p>
        <strong>{{ $trainingCount }}</strong>
        <span>Total assigned to your trainer profile</span>
    </section>
    <section class="table-card dashboard-stat-card">
        <p class="eyebrow">PUBLISHED</p>
        <strong>{{ $publishedCount }}</strong>
        <span>Visible in the public training catalog</span>
    </section>
</div>

<section class="table-card trainer-dashboard-list">
    <div class="page-toolbar">
        <div><h2>Recent trainings</h2><p>Only trainings assigned to your profile appear here.</p></div>
        <a class="text-button" href="{{ route('trainer.trainings.index') }}">All trainings</a>
    </div>
    @forelse ($trainings as $training)
        <div class="trainer-dashboard-row">
            <span>
                <strong>{{ $training->title }}</strong>
                <small>{{ $training->starts_on->format('M j, Y') }} · {{ $training->registrations_count }} registrations</small>
            </span>
            <span class="status-chip">{{ \Illuminate\Support\Str::headline($training->status) }}</span>
            <a class="text-button" href="{{ route('trainer.trainings.edit', $training) }}">Edit</a>
        </div>
    @empty
        <p class="empty-state">You have not created any trainings yet.</p>
    @endforelse
</section>
@endsection
