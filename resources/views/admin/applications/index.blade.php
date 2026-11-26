@extends('layouts.panel')

@section('page-title', 'Applications')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Job applications',
        'description' => 'Review candidate submissions and update their status.',
        'createLabel' => 'Add application',
        'emptyMessage' => 'No applications have been submitted.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
