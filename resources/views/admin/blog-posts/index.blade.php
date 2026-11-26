@extends('layouts.panel')

@section('page-title', 'Blog posts')

@section('panel-content')
    @include('admin.partials.resource-grid', [
        'resourceTitle' => 'Blog posts',
        'description' => 'Write, publish, and schedule articles for the public website.',
        'createLabel' => 'Add blog post',
        'emptyMessage' => 'No blog posts have been created.',
        'editable' => true,
        'deletable' => true,
    ])
@endsection
