@extends('layouts.panel')

@section('page-title', 'Trainings')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Training programs',
        'description' => auth()->user()->is_admin ? 'Manage public training listings, banners, trainers and student registrations.' : 'Manage only the trainings assigned to your trainer profile.',
        'createLabel' => 'Add training',
        'emptyMessage' => 'No trainings have been added.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
