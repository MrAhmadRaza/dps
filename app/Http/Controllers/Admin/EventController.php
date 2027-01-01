<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventPhoto;
use App\Models\SchoolEvent;
use App\Models\SiteSetting;
use App\Services\Events\EventPhotoStore;
use App\Services\Events\HomeEvents;
use App\Services\Images\WebImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Website > Events: events and photos shown on the landing page. */
class EventController extends Controller
{
    public function __construct(private EventPhotoStore $store)
    {
    }

    public function index(): View
    {
        return view('admin.events.index', [
            'events'  => SchoolEvent::with('photos')->withCount('photos')->newestFirst()->paginate(20),
            'heading' => SiteSetting::get(HomeEvents::HEADING_KEY, config('school.events.heading')),
            'slogan'  => SiteSetting::get(HomeEvents::SLOGAN_KEY, config('school.events.slogan')),
            'onHome'  => config('school.events.on_home'),
            'gdReady' => WebImage::available(),
            'pageTitle' => 'Events',
        ]);
    }

    public function updateSection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'heading' => ['required', 'string', 'max:80'],
            'slogan'  => ['nullable', 'string', 'max:160'],
        ]);

        SiteSetting::put(HomeEvents::HEADING_KEY, $data['heading']);
        SiteSetting::put(HomeEvents::SLOGAN_KEY, $data['slogan'] ?? '');

        return back()->with('success', 'Section heading saved.');
    }

    public function create(): View
    {
        return view('admin.events.form', ['event' => new SchoolEvent(['is_published' => true]), 'gdReady' => WebImage::available(), 'pageTitle' => 'Add event']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $event = SchoolEvent::create($data);
        $errors = $this->store->add($event, $request->file('photos', []));

        return $this->done($event, 'Event added.', $errors);
    }

    public function edit(SchoolEvent $event): View
    {
        return view('admin.events.form', ['event' => $event->load('photos'), 'gdReady' => WebImage::available(), 'pageTitle' => 'Edit event']);
    }

    public function update(Request $request, SchoolEvent $event): RedirectResponse
    {
        $data = $this->validated($request, $event);

        DB::transaction(function () use ($request, $event, $data) {
            $event->update($data);

            $remove = collect($request->input('remove', []))->map(fn ($id) => (int) $id);
            $photos = $event->photos()->get();

            foreach ($photos as $photo) {
                if ($remove->contains($photo->id)) {
                    $photo->deleteFiles();
                    $photo->delete();
                    continue;
                }
                $caption = trim((string) $request->input("captions.{$photo->id}", $photo->caption));
                $photo->caption = $caption === '' ? null : mb_substr($caption, 0, 150);
                $photo->save();
            }

            // The cover is simply the first photo.
            $coverId = (int) $request->input('cover');
            $order = 1;
            foreach ($event->photos()->get() as $photo) {
                $photo->update(['sort_order' => $photo->id === $coverId ? 0 : $order++]);
            }
        });

        $errors = $this->store->add($event, $request->file('photos', []));

        return $this->done($event, 'Event saved.', $errors);
    }

    public function destroy(SchoolEvent $event): RedirectResponse
    {
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted.');
    }

    private function validated(Request $request, ?SchoolEvent $event): array
    {
        $cfg = config('school.events');
        $kept = $event ? $event->photos()->whereNotIn('id', (array) $request->input('remove', []))->count() : 0;
        $room = max(0, $cfg['max_photos'] - $kept);

        $data = $request->validate([
            'title'        => ['required', 'string', 'max:120'],
            'event_date'   => ['nullable', 'date'],
            'summary'      => ['nullable', 'string', 'max:300'],
            'photos'       => [$kept === 0 ? 'required' : 'nullable', 'array', "max:{$room}"],
            'photos.*'     => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$cfg['max_upload_kb']}", 'dimensions:max_width=9000,max_height=9000'],
            'captions.*'   => ['nullable', 'string', 'max:150'],
        ], [
            'photos.required' => 'Add at least one photo.',
            'photos.max'      => "An event can have up to {$cfg['max_photos']} photos.",
            'photos.*.image'  => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.mimes'  => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.max'    => 'Each photo must be under ' . round($cfg['max_upload_kb'] / 1024) . ' MB.',
            'photos.*.uploaded' => 'A photo failed to upload. It may be larger than the server allows.',
        ]);

        return [
            'title'        => $data['title'],
            'event_date'   => $data['event_date'] ?? null,
            'summary'      => $data['summary'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ];
    }

    private function done(SchoolEvent $event, string $message, array $errors): RedirectResponse
    {
        $redirect = redirect()->route('admin.events.edit', $event)->with('success', $message);

        if ($errors) {
            $redirect->with('error', count($errors) . ' photo(s) could not be saved: ' . implode('; ', $errors));
        }

        return $redirect;
    }
}
