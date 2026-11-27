@extends('layouts.panel')

@section('page-title', 'Location images')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Location images',
        'description' => 'Upload images for homepage location cards. Use the same spelling as the location entered on job listings.',
        'createLabel' => 'Add location image',
        'emptyMessage' => 'No location images have been added.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
