@extends('layouts.panel')

@section('page-title', 'Training students')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Student registrations',
        'description' => 'Review student sign-ups and update their registration status.',
        'createLabel' => 'Add registration',
        'emptyMessage' => 'No students have registered yet.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
