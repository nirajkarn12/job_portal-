@extends('layouts.panel')

@section('page-title', 'Browse jobs')

@section('panel-content')
<div class="page-toolbar">
    <div>
        <h2>Current job vacancies</h2>
        <p>Browse active opportunities and apply to roles that match your goals.</p>
    </div>
</div>

<section class="table-card resource-table-card">
    @include('admin.partials.table-filters')
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    @foreach ($headers as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        @foreach ($headers as $key => $label)
                            @php($value = data_get($record, $key))
                            <td>
                                @if ($value instanceof \DateTimeInterface)
                                    {{ $value->format('M j, Y') }}
                                @elseif ($key === 'status' && $value)
                                    <span class="status-chip">{{ \Illuminate\Support\Str::headline($value) }}</span>
                                @else
                                    {{ $value ?: '—' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="action-cell">
                            <a class="text-button" href="{{ route('admin.jobs.show', $record) }}">View</a>
                            @if (in_array($record->id, $appliedJobIds, true))
                                <span class="status-chip status-positive">Applied</span>
                            @else
                                <form method="POST" action="{{ route('admin.jobs.apply', $record) }}">
                                    @csrf
                                    <button class="text-button" type="submit">Apply</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ in_array($record->id, $savedJobIds, true) ? route('jobs.unsave', ['job' => $record->slug]) : route('jobs.save', ['job' => $record->slug]) }}">
                                @csrf
                                @if (in_array($record->id, $savedJobIds, true)) @method('DELETE') @endif
                                <button class="text-button" type="submit">{{ in_array($record->id, $savedJobIds, true) ? 'Unsave' : 'Save' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="{{ count($headers) + 1 }}">No current vacancies match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $records->links() }}</div>
</section>
@endsection
