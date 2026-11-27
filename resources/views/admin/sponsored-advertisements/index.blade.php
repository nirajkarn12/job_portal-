@extends('layouts.panel')

@section('page-title', 'Sponsored advertisements')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Sponsored advertisements',
        'description' => 'Manage clickable banner images and choose where they appear on the website.',
        'createLabel' => 'Add sponsored advertisement',
        'emptyMessage' => 'No sponsored advertisements have been added.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
