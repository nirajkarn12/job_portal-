<div class="page-toolbar">
    <div>
        <h2>{{ $resourceTitle }}</h2>
        <p>{{ $description }}</p>
    </div>
    @if (! empty($createLabel))
        <a class="primary-link" href="{{ route($routeName.'.create') }}">{{ $createLabel }}</a>
    @endif
</div>

<section class="table-card resource-table-card">
    @php($hasShowRoute = \Illuminate\Support\Facades\Route::has($routeName.'.show'))
    @include('admin.partials.table-filters')
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    @foreach ($headers as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    @if (! empty($editable) || ! empty($deletable) || $hasShowRoute)
                        <th>Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        @foreach ($headers as $key => $label)
                            @php($value = data_get($record, $key))
                            <td>
                                @if ($key === 'logo_original_name' && ($record->logoMedia() || $value))
                                    <img class="company-logo-preview" src="{{ route('admin.companies.logo', ['company' => $record, 'v' => $record->logoMedia()?->id ?? $record->updated_at?->format('Uu')]) }}" alt="Logo for {{ $record->name }}">
                                @elseif ($key === 'category_image' && $record->imageMedia())
                                    <img class="company-logo-preview category-grid-image" src="{{ route('job-categories.image', ['jobCategory' => $record, 'v' => $record->imageMedia()?->id]) }}" alt="Image for {{ $record->name }}">
                                @elseif ($key === 'location_image' && $record->imageMedia())
                                    <img class="company-logo-preview category-grid-image" src="{{ route('location-images.image', ['locationImage' => $record, 'v' => $record->imageMedia()?->id]) }}" alt="Image for {{ $record->name }}">
                                @elseif ($key === 'sponsored_advertisement_image' && $record->imageMedia())
                                    <img class="company-logo-preview category-grid-image" src="{{ route('sponsored-advertisements.image', ['sponsoredAdvertisement' => $record, 'v' => $record->imageMedia()?->id]) }}" alt="Banner for {{ $record->title }}">
                                @elseif ($key === 'photo_original_name' && ($record->photoMedia() || $value))
                                    <img class="company-logo-preview" src="{{ route($routeName.'.photo', ['trainer' => $record, 'v' => $record->photoMedia()?->id ?? $record->updated_at?->format('Uu')]) }}" alt="Photo of {{ $record->name }}">
                                @elseif ($key === 'banner_original_name' && ($record->bannerMedia() || $value))
                                    <img class="company-logo-preview" src="{{ route($routeName.'.banner', ['training' => $record, 'v' => $record->bannerMedia()?->id ?? $record->updated_at?->format('Uu')]) }}" alt="Banner for {{ $record->title }}">
                                @elseif ($key === 'resume_original_name' && ($record->resumeMedia() || $value))
                                    <a class="subtle-link" href="{{ route($routeName.'.resume', $record) }}">{{ $record->resumeMedia()?->name ?: $value }}</a>
                                @elseif ($value instanceof \DateTimeInterface)
                                    {{ $value->format('M j, Y') }}
                                @elseif ($key === 'last_activity' && $value)
                                    {{ \Illuminate\Support\Carbon::createFromTimestamp((int) $value)->format('M j, Y H:i') }}
                                @elseif (is_bool($value))
                                    <span class="status-chip {{ $value ? 'status-positive' : 'status-neutral' }}">
                                        {{ $value ? 'Yes' : 'No' }}
                                    </span>
                                @elseif (in_array($key, ['status', 'employment_type', 'workplace_type', 'account_type'], true) && $value)
                                    <span class="status-chip">{{ \Illuminate\Support\Str::headline($value) }}</span>
                                @else
                                    {{ $value ?: '—' }}
                                @endif
                            </td>
                        @endforeach
                        @if (! empty($editable) || ! empty($deletable) || $hasShowRoute)
                            <td class="action-cell">
                                @if (! empty($editable))
                                    <a class="text-button" href="{{ route($routeName.'.edit', $record) }}">Edit</a>
                                @endif
                                @if ($hasShowRoute)
                                    <a class="text-button" href="{{ route($routeName.'.show', $record) }}">Show</a>
                                @endif
                                @if (! empty($deletable))
                                    <form method="POST" action="{{ route($routeName.'.destroy', $record) }}" data-swal-confirm="Delete this record?" data-swal-confirm-text="This action cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-button danger-button" type="submit">
                                            {{ $routeName === 'admin.sessions' ? 'Revoke' : 'Delete' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td class="empty-state" colspan="{{ count($headers) + ((! empty($editable) || ! empty($deletable) || $hasShowRoute) ? 1 : 0) }}">
                            {{ $emptyMessage ?? 'No records found.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $records->links() }}</div>
</section>
