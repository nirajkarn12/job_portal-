@extends('layouts.panel')

@section('page-title', 'Job categories')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Job categories',
        'description' => 'Organize vacancies into searchable categories.',
        'createLabel' => 'Add category',
        'emptyMessage' => 'No job categories have been added.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
