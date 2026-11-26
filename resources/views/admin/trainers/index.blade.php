@extends('layouts.panel')

@section('page-title', 'Trainers')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Trainer profiles',
        'description' => 'Manage trainers, their profiles and the trainings they lead.',
        'createLabel' => 'Add trainer',
        'emptyMessage' => 'No trainers have been added.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
