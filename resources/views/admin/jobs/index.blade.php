@extends('layouts.panel')

@section('page-title', 'Vacancies')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Job vacancies',
        'description' => 'Create and manage job listings and publication status.',
        'createLabel' => 'Add vacancy',
        'emptyMessage' => 'No vacancies have been created.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
