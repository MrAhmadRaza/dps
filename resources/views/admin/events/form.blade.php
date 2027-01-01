@extends('admin.layouts.app')
@php
    $editing = $event->exists;
    $cfg = config('school.events');
    $photos = $editing ? $event->photos : collect();
    $coverId = old('cover', $photos->first()?->id);
@endphp
@section('content')
@include('admin.partials.page-head', [
    'title'   => $editing ? 'Edit event' : 'Add event',
    'sub'     => $editing ? $event->title : 'Add a title, a short message and photos. The newest events appear on the landing page.',
    'actions' => '<a href="' . route('admin.events.index') . '" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i>All events</a>',
])

@unless ($gdReady)
    <div class="alert alert-warning">Photo compression is switched off on this server (PHP GD extension), so new photos can't be uploaded. Ask the developer to enable it.</div>
@endunless

<form method="POST" enctype="multipart/form-data" class="panel" style="max-width: 1100px" data-event-form
      action="{{ $editing ? route('admin.events.update', $event) : route('admin.events.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="form-section">
        <h2 class="form-section-title">Details</h2>
        <p class="form-section-sub">Shown with the photos on the landing page.</p>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="title">Event title</label>
                <input type="text" id="title" name="title" maxlength="120" value="{{ old('title', $event->title) }}" class="form-control @error('title') is-invalid @enderror" placeholder="e.g. Annual Sports Gala 2026" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="event_date">Date <span class="text-muted">(optional)</span></label>
                <input type="date" id="event_date" name="event_date" value="{{ old('event_date', $event->event_date?->format('Y-m-d')) }}" class="form-control @error('event_date') is-invalid @enderror">
                @error('event_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="summary">Short message <span class="text-muted">(optional)</span></label>
                <textarea id="summary" name="summary" rows="2" maxlength="300" class="form-control @error('summary') is-invalid @enderror" placeholder="One or two sentences about the event.">{{ old('summary', $event->summary) }}</textarea>
                @error('summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Up to 300 characters.</div>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_published" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published" value="1" @checked(old('is_published', $event->is_published))>
                    <label class="form-check-label" for="is_published">Show on the website</label>
                </div>
            </div>
        </div>
    </div>

    @if ($photos->isNotEmpty())
        <div class="form-section">
            <h2 class="form-section-title">Photos ({{ $photos->count() }})</h2>
            <p class="form-section-sub">Choose the cover photo, add captions, or tick photos to remove them when you save.</p>
            <div class="ev-grid">
                @foreach ($photos as $photo)
                    <div class="ev-photo">
                        <button type="button" class="ev-photo-img" data-zoom="{{ $photo->url() }}" aria-label="View larger">
                            <img src="{{ $photo->thumbUrl() }}" alt="{{ $photo->caption }}" loading="lazy">
                        </button>
                        <input type="text" name="captions[{{ $photo->id }}]" maxlength="150" value="{{ old("captions.{$photo->id}", $photo->caption) }}" class="form-control form-control-sm" placeholder="Caption (optional)" aria-label="Caption">
                        <div class="ev-photo-opts">
                            <label class="form-check-label"><input class="form-check-input me-1" type="radio" name="cover" value="{{ $photo->id }}" @checked((int) $coverId === $photo->id)>Cover</label>
                            <label class="form-check-label text-danger"><input class="form-check-input me-1" type="checkbox" name="remove[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('remove', [])))>Remove</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="form-section">
        <h2 class="form-section-title">{{ $editing ? 'Add more photos' : 'Photos' }}</h2>
        <p class="form-section-sub">JPG, PNG or WebP. Photos are resized to {{ $cfg['max_edge'] }} px and compressed for the web automatically. Up to {{ $cfg['max_photos'] }} photos per event.</p>
        <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple
               class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror" @disabled(!$gdReady) data-event-photos>
        @error('photos')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @foreach ($errors->get('photos.*') as $messages)
            <div class="invalid-feedback d-block">{{ $messages[0] }}</div>
            @break
        @endforeach
        <div class="form-text" data-event-photos-status>You can select several photos at once.</div>
        <div class="ev-grid ev-grid-new mt-3" data-event-photos-preview></div>
    </div>

    <div class="form-actions">
        <a href="{{ route('admin.events.index') }}" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-primary" data-event-submit><i class="fa-solid fa-floppy-disk"></i>{{ $editing ? 'Save event' : 'Add event' }}</button>
    </div>
</form>
@endsection

@push('scripts')
    <script src="{{ asset('admin_assets/js/events.js') }}?v={{ @filemtime(public_path('admin_assets/js/events.js')) ?: 1 }}"></script>
@endpush
