@extends('admin.layouts.app')
@section('content')
@include('admin.partials.page-head', [
    'title'   => 'Events',
    'sub'     => "Shown on the website, newest first. The {$onHome} newest published events appear on the landing page.",
    'actions' => '<a href="' . route('admin.events.create') . '" class="btn btn-primary"><i class="fa-solid fa-plus"></i>Add event</a>',
])

@unless ($gdReady)
    <div class="alert alert-warning">Photo compression is switched off on this server (PHP GD extension), so new photos can't be uploaded. Ask the developer to enable it.</div>
@endunless

<form method="POST" action="{{ route('admin.events.section') }}" class="panel mb-4">
    @csrf
    <div class="form-section">
        <h2 class="form-section-title">Section heading</h2>
        <p class="form-section-sub">The title and short line above the events on the landing page.</p>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label" for="heading">Heading</label>
                <input type="text" id="heading" name="heading" maxlength="80" value="{{ old('heading', $heading) }}" class="form-control @error('heading') is-invalid @enderror" required>
                @error('heading')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-7">
                <label class="form-label" for="slogan">Slogan <span class="text-muted">(optional)</span></label>
                <input type="text" id="slogan" name="slogan" maxlength="160" value="{{ old('slogan', $slogan) }}" class="form-control @error('slogan') is-invalid @enderror">
                @error('slogan')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i>Save heading</button>
    </div>
</form>

<div class="panel">
    @if ($events->isEmpty())
        <div class="panel-body text-center text-muted py-5">
            <p class="mb-3">No events yet.</p>
            <a href="{{ route('admin.events.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i>Add the first event</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th style="width:96px">Cover</th><th>Event</th><th>Date</th><th class="text-center">Photos</th><th>Status</th><th class="text-center">Actions</th></tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        @php $cover = $event->cover(); @endphp
                        <tr>
                            <td>
                                @if ($cover)
                                    <img src="{{ $cover->thumbUrl() }}" alt="" class="ev-thumb" width="80" height="54" loading="lazy">
                                @else
                                    <span class="ev-thumb ev-thumb-empty"><i class="fa-regular fa-image"></i></span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.events.edit', $event) }}" class="fw-semibold">{{ $event->title }}</a>
                                @if ($event->summary)<div class="text-muted small text-truncate" style="max-width:420px">{{ $event->summary }}</div>@endif
                            </td>
                            <td class="text-nowrap">{{ $event->event_date?->format('j M Y') ?? '—' }}</td>
                            <td class="text-center">{{ $event->photos_count }}</td>
                            <td>
                                @if (!$event->is_published)
                                    <span class="chip chip-muted">Hidden</span>
                                @elseif ($event->photos_count === 0)
                                    <span class="chip chip-warning">No photos</span>
                                @else
                                    <span class="chip chip-success">Published</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @include('admin.partials.row-actions', ['actions' => [
                                    ['href' => route('admin.events.edit', $event), 'icon' => 'fa-regular fa-pen-to-square', 'label' => 'Edit event'],
                                    ['type' => 'delete', 'href' => route('admin.events.destroy', $event), 'label' => 'Delete event', 'confirm' => "Delete \"{$event->title}\" and all its photos? This cannot be undone."],
                                ]])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($events->hasPages())
            <div class="panel-foot">{{ $events->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif
</div>
@endsection
