@extends('layouts.panel')

@section('page-title', $resourceTitle)

@section('panel-content')
@php
    $detailImage = null;
    $detailImageAlt = $resourceTitle;
    $detailImageClass = 'resource-detail-banner';

    if ($routeName === 'admin.companies') {
        $hasStoredLogo = $record->logoMedia() || ($record->logo_path && $record->logo_original_name);
        $detailImage = $hasStoredLogo ? route('admin.companies.logo', ['company' => $record, 'v' => $record->logoMedia()?->id ?? $record->updated_at?->format('Uu')]) : $record->logo_url;
        $detailImageAlt = 'Logo for '.$record->name;
        $detailImageClass = 'resource-detail-logo';
    } elseif ($routeName === 'admin.trainers') {
        $hasStoredPhoto = $record->photoMedia() || ($record->photo_path && $record->photo_original_name);
        $detailImage = $hasStoredPhoto ? route('admin.trainers.photo', ['trainer' => $record, 'v' => $record->photoMedia()?->id ?? $record->updated_at?->format('Uu')]) : $record->photo_url;
        $detailImageAlt = 'Photo of '.$record->name;
        $detailImageClass = 'resource-detail-portrait';
    } elseif ($routeName === 'admin.job-categories' && $record->imageMedia()) {
        $detailImage = route('job-categories.image', ['jobCategory' => $record, 'v' => $record->imageMedia()?->id]);
        $detailImageAlt = 'Image for '.$record->name;
        $detailImageClass = 'resource-detail-category';
    } elseif ($routeName === 'admin.trainings') {
        $hasStoredBanner = $record->bannerMedia() || ($record->banner_path && $record->banner_original_name);
        $detailImage = $hasStoredBanner ? route('admin.trainings.banner', ['training' => $record, 'v' => $record->bannerMedia()?->id ?? $record->updated_at?->format('Uu')]) : $record->banner_url;
        $detailImageAlt = 'Banner for '.$record->title;
    }
@endphp
<div class="page-toolbar">
    <div>
        <h2>{{ $resourceTitle }}</h2>
        <p>Review the saved record details.</p>
    </div>
    <div class="action-cell">
        <a class="text-button" href="{{ route($routeName.'.index') }}">Back to list</a>
        @if ($editable ?? true)
            <a class="primary-link" href="{{ route($routeName.'.edit', $record) }}">Edit</a>
        @endif
    </div>
</div>
<section class="table-card resource-detail-card">
    @if ($detailImage)
        <div class="resource-detail-image">
            <img class="{{ $detailImageClass }}" src="{{ $detailImage }}" alt="{{ $detailImageAlt }}">
        </div>
    @endif
    <dl class="resource-details">
        @foreach ($headers as $key => $label)
            @continue(in_array($key, ['logo_original_name', 'photo_original_name', 'banner_original_name', 'category_image'], true))
            @php($value = data_get($record, $key))
            <div>
                <dt>{{ $label }}</dt>
                <dd>
                    @if ($key === 'resume_original_name' && ($record->resumeMedia() || $value))
                        <a class="subtle-link" href="{{ route($routeName.'.resume', $record) }}">{{ $record->resumeMedia()?->name ?: $value }}</a>
                    @elseif ($value instanceof \DateTimeInterface)
                        {{ $value->format('M j, Y H:i') }}
                    @elseif (is_bool($value))
                        <span class="status-chip {{ $value ? 'status-positive' : 'status-neutral' }}">{{ $value ? 'Yes' : 'No' }}</span>
                    @elseif (in_array($key, ['status', 'employment_type', 'workplace_type', 'account_type'], true) && $value)
                        <span class="status-chip">{{ \Illuminate\Support\Str::headline($value) }}</span>
                    @else
                        {{ $value ?: '—' }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</section>
@endsection
