@extends('layouts.panel')

@section('page-title', 'Applications')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Job applications',
        'description' => $description,
        'createLabel' => $createLabel,
        'emptyMessage' => 'No applications have been submitted.',
        'editable' => $editable,
        'deletable' => $deletable,
    ])
@endsection
