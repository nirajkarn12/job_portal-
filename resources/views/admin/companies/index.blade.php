@extends('layouts.panel')

@section('page-title', 'Companies')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Company profiles',
        'description' => 'Manage employer profiles and their portal details.',
        'createLabel' => 'Add company',
        'emptyMessage' => 'No companies have been added.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
