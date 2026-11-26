@extends('layouts.panel')

@section('page-title', $category->exists ? 'Edit category' : 'Add category')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>Job category</h2><p>Use categories to help candidates find related vacancies.</p></div>
    <form class="resource-form" method="POST" action="{{ $category->exists ? route('admin.job-categories.update', $category) : route('admin.job-categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="name">Category name *</label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="100">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="191" placeholder="generated-from-name">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5">{{ old('description', $category->description) }}</textarea>
                @error('description') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.job-categories.index', 'submitLabel' => $category->exists ? 'Save category' : 'Create category'])
    </form>
</section>
@endsection
