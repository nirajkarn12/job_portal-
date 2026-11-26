@extends('layouts.panel')

@section('page-title', 'Users')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Portal users',
        'description' => 'Manage candidate, employer and administrator accounts.',
        'createLabel' => 'Add user',
        'emptyMessage' => 'No user accounts have been registered.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
