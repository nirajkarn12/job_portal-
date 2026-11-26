@extends('layouts.panel')

@section('page-title', 'Sessions')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Signed-in sessions',
        'description' => 'Review recent sessions or revoke an account session. Session contents are never displayed.',
        'emptyMessage' => 'No database sessions were found.',
        'editable' => false,
        'deletable' => true,
    ])
@endsection
