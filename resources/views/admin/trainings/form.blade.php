@extends('layouts.panel')

@section('page-title', $training->exists ? 'Edit training' : 'Add training')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Training details</h2>
        <p>{{ auth()->user()->isAdmin() ? 'Published trainings appear on the public training page and accept student registrations.' : 'You can manage only trainings assigned to your trainer profile.' }}</p>
    </div>
    @if ($trainers->isEmpty())
        <div hidden data-app-toast data-toast-type="warning" data-toast-message="Add an active trainer before creating a training."></div>
        @if (auth()->user()->isAdmin())
            <a class="primary-link" href="{{ route('admin.trainers.create') }}">Add trainer</a>
        @endif
    @else
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $training->exists ? route($routeName.'.update', $training) : route($routeName.'.store') }}">
        @csrf
        @if ($training->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="title">Title *</label>
                <input id="title" name="title" value="{{ old('title', $training->title) }}" required maxlength="191">
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $training->slug) }}" maxlength="191" placeholder="generated-from-title">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            @if (auth()->user()->isAdmin())
                <div class="form-field">
                    <label for="trainer_id">Trainer *</label>
                    <select id="trainer_id" name="trainer_id" required>
                        @foreach ($trainers as $trainer)
                            <option value="{{ $trainer->id }}" @selected(old('trainer_id', $training->trainer_id) == $trainer->id)>{{ $trainer->name }} · {{ $trainer->role }}</option>
                        @endforeach
                    </select>
                    @error('trainer_id') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            @else
                <div class="form-field">
                    <label>Trainer</label>
                    <p class="muted-copy">{{ $trainers->first()->name }} · {{ $trainers->first()->role }}</p>
                </div>
            @endif
            <div class="form-field">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\Training::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $training->status ?? 'draft') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="tagline">Tagline</label>
                <input id="tagline" name="tagline" value="{{ old('tagline', $training->tagline) }}" maxlength="191">
                @error('tagline') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="starts_on">Start date *</label>
                <input id="starts_on" name="starts_on" type="date" value="{{ old('starts_on', $training->starts_on?->format('Y-m-d')) }}" required>
                @error('starts_on') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="ends_on">End date *</label>
                <input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on', $training->ends_on?->format('Y-m-d')) }}" required>
                @error('ends_on') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="session_count">Number of sessions *</label>
                <input id="session_count" name="session_count" type="number" min="1" max="1000" value="{{ old('session_count', $training->session_count ?? 1) }}" required>
                @error('session_count') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="duration_hours">Total duration (hours) *</label>
                <input id="duration_hours" name="duration_hours" type="number" min="0.01" step="0.01" value="{{ old('duration_hours', $training->duration_hours) }}" required>
                @error('duration_hours') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="timing">Timing *</label>
                <input id="timing" name="timing" value="{{ old('timing', $training->timing) }}" required maxlength="191" placeholder="7:00 PM to 9:00 PM">
                @error('timing') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="venue">Venue *</label>
                <input id="venue" name="venue" value="{{ old('venue', $training->venue) }}" required maxlength="191">
                @error('venue') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="registration_deadline">Last date to register</label>
                <input id="registration_deadline" name="registration_deadline" type="date" value="{{ old('registration_deadline', $training->registration_deadline?->format('Y-m-d')) }}">
                @error('registration_deadline') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="seat_limit">Student capacity (optional)</label>
                <input id="seat_limit" name="seat_limit" type="number" min="1" value="{{ old('seat_limit', $training->seat_limit) }}">
                @error('seat_limit') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="banner_url">Banner URL (HTTPS)</label>
                <input id="banner_url" name="banner_url" type="url" value="{{ old('banner_url', $training->banner_url) }}" placeholder="https://">
                @error('banner_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="banner_file">Upload training banner (JPG, PNG, GIF, WEBP or BMP; max 10 MB)</label>
                <input id="banner_file" name="banner_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('banner_file') <span class="field-error">{{ $message }}</span> @enderror
                <label for="banner_media_id">Or choose an image from the media library</label>
                <select id="banner_media_id" name="banner_media_id">
                    <option value="">Keep the current banner</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('banner_media_id') == $mediaItem->id)>
                            {{ $mediaItem->name }}
                        </option>
                    @endforeach
                </select>
                @error('banner_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($training->bannerMedia() || ($training->banner_path && $training->banner_original_name))
                    <img class="training-banner-preview" src="{{ route($routeName.'.banner', ['training' => $training, 'v' => $training->bannerMedia()?->id ?? $training->updated_at?->format('Uu')]) }}" alt="Current banner for {{ $training->title }}">
                    <span class="muted-copy">{{ $training->bannerMedia()?->name ?: $training->banner_original_name }}</span>
                    <label class="checkbox-field"><input type="checkbox" name="remove_banner" value="1"> Remove uploaded banner</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="summary_markdown">Summary (Markdown)</label>
                <div class="markdown-editor" data-markdown-editor>
                    <div class="markdown-toolbar" role="toolbar" aria-label="Markdown formatting">
                        <button type="button" data-markdown-wrap="**">Bold</button>
                        <button type="button" data-markdown-wrap="_">Italic</button>
                        <button type="button" data-markdown-prefix="## ">Heading</button>
                        <button type="button" data-markdown-prefix="- ">List item</button>
                        <button type="button" data-markdown-link>Link</button>
                    </div>
                    <textarea id="summary_markdown" name="summary_markdown" rows="10" data-markdown-source>{{ old('summary_markdown', $training->summary_markdown) }}</textarea>
                </div>
                <span class="muted-copy">Markdown is rendered safely on the public training page; raw HTML is removed.</span>
                @error('summary_markdown') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => $routeName.'.index', 'submitLabel' => $training->exists ? 'Save training' : 'Create training'])
    </form>
    @endif
</section>
@endsection
