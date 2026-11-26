@extends('layouts.panel')

@section('page-title', 'Media library')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Upload to the media library</h2>
        <p>Files uploaded here are stored in Spatie's media table. Public images can be selected for branding and company/training records; private documents remain admin-only.</p>
    </div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.media.store') }}">
        @csrf
        <div class="form-grid">
            <div class="form-field form-field-wide">
                <label for="file">Image or document (max 10 MB) *</label>
                <input id="file" name="file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.pdf,.doc,.docx,.rtf,.odt,.txt" required>
                @error('file') <span class="field-error">{{ $message }}</span> @enderror
                <p class="muted-copy">Active PHP limits: {{ ini_get('upload_max_filesize') }} per file, {{ ini_get('post_max_size') }} per request. Apache may need a restart after changing its PHP configuration.</p>
            </div>
            <div class="form-field">
                <label for="visibility">Visibility *</label>
                <select id="visibility" name="visibility" required>
                    <option value="private" @selected(old('visibility', 'private') === 'private')>Private (admin only)</option>
                    <option value="public" @selected(old('visibility') === 'public')>Public image</option>
                </select>
                @error('visibility') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="alt_text">Image description (optional)</label>
                <input id="alt_text" name="alt_text" value="{{ old('alt_text') }}" maxlength="255">
                @error('alt_text') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="form-actions">
            <button class="primary-button" type="submit">Upload media</button>
        </div>
    </form>
</section>

<div class="page-toolbar">
    <div>
        <h2>Files</h2>
        <p>Only public images are served on the public website. Private files are downloadable by administrators only.</p>
    </div>
</div>
<section class="table-card resource-table-card">
    @include('admin.partials.table-filters')
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Preview</th>
                    <th>File</th>
                    <th>Collection / access</th>
                    <th>Size</th>
                    <th>Used by</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mediaItems as $mediaItem)
                    <tr>
                        <td>
                            @if (str_starts_with((string) $mediaItem->mime_type, 'image/'))
                                <img class="company-logo-preview" src="{{ route('admin.media.preview', $mediaItem) }}" alt="{{ $mediaItem->getCustomProperty('alt_text') ?: $mediaItem->name }}">
                            @else
                                <span class="status-chip">Document</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $mediaItem->name }}</strong>
                            <div class="muted-copy">{{ $mediaItem->mime_type ?: 'Unknown type' }}</div>
                            <form method="POST" action="{{ route('admin.media.update', $mediaItem) }}">
                                @csrf
                                @method('PUT')
                                <label class="sr-only" for="alt_text_{{ $mediaItem->id }}">Image description</label>
                                <input id="alt_text_{{ $mediaItem->id }}" name="alt_text" value="{{ $mediaItem->getCustomProperty('alt_text') }}" maxlength="255" placeholder="Image description">
                                <button class="text-button" type="submit">Save description</button>
                            </form>
                        </td>
                        <td>
                            {{ \Illuminate\Support\Str::headline($mediaItem->collection_name) }}
                            <div><span class="status-chip {{ $mediaItem->getCustomProperty('visibility') === 'public' ? 'status-positive' : 'status-neutral' }}">{{ \Illuminate\Support\Str::headline($mediaItem->getCustomProperty('visibility', 'private')) }}</span></div>
                        </td>
                        <td>{{ $mediaItem->size ? number_format($mediaItem->size / 1024, 1).' KB' : '—' }}</td>
                        <td>{{ $mediaItem->collection_name === 'library' ? 'Library' : 'Attached to record' }}</td>
                        <td class="action-cell">
                            <a class="text-button" href="{{ route('admin.media.download', $mediaItem) }}">Download</a>
                            @if ($mediaItem->collection_name === 'library')
                                <form method="POST" action="{{ route('admin.media.destroy', $mediaItem) }}" data-swal-confirm="Delete this media file?" data-swal-confirm-text="This action cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-button danger-button" type="submit">Delete</button>
                                </form>
                            @else
                                <span class="muted-copy">Managed by its record</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="6">No media files found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $mediaItems->links() }}</div>
</section>
@endsection
