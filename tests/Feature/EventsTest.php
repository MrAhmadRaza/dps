<?php

namespace Tests\Feature;

use App\Models\EventPhoto;
use App\Models\Role;
use App\Models\SchoolEvent;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $dir = 'upload/events-test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['school.events.upload_dir' => $this->dir]);
        $role = Role::create(['role_name' => 'superadmin']);
        $this->admin = User::create(['name' => 'Office', 'email' => 'office@dps.test', 'password' => 'secret-pass', 'role_id' => $role->id]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path($this->dir));
        parent::tearDown();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'web');
    }

    private function photo(string $name = 'gala.jpg', int $w = 4000, int $h = 3000): UploadedFile
    {
        return UploadedFile::fake()->image($name, $w, $h);
    }

    public function test_the_default_sports_gala_event_is_on_the_landing_page(): void
    {
        $event = SchoolEvent::first();
        $this->assertSame('Annual Sports Gala 2026', $event->title);
        $this->assertCount(5, $event->photos);
        foreach ($event->photos as $p) {
            $this->assertFileExists(public_path($p->path));
            $this->assertFileExists(public_path($p->thumb_path));
        }

        $this->get('/')->assertOk()
            ->assertSee('id="events"', false)
            ->assertSee('Annual Sports Gala 2026')
            ->assertSee(config('school.events.heading'))
            ->assertSee('href="#events"', false);
    }

    public function test_guests_cannot_manage_events(): void
    {
        $this->get(route('admin.events.index'))->assertRedirect();
        $this->post(route('admin.events.store'), ['title' => 'X'])->assertRedirect();
        $this->assertSame(1, SchoolEvent::count());
    }

    public function test_admin_adds_an_event_and_photos_are_resized_and_compressed(): void
    {
        $this->asAdmin()->get(route('admin.events.index'))->assertOk()->assertSee('Annual Sports Gala 2026');
        $this->asAdmin()->get(route('admin.events.create'))->assertOk();

        $res = $this->asAdmin()->post(route('admin.events.store'), [
            'title' => 'Science Exhibition', 'event_date' => '2027-02-10', 'summary' => 'Projects by our students.',
            'is_published' => '1', 'photos' => [$this->photo('a.jpg'), $this->photo('b.png', 1200, 800)],
        ]);

        $event = SchoolEvent::where('title', 'Science Exhibition')->firstOrFail();
        $res->assertRedirect(route('admin.events.edit', $event))->assertSessionHas('success')->assertSessionMissing('error');

        $photos = $event->photos;
        $this->assertCount(2, $photos);
        [$big, $small] = $photos;
        $this->assertStringStartsWith($this->dir . '/' . $event->id . '/', $big->path);
        $this->assertSame([1600, 1200], array_slice(getimagesize(public_path($big->path)), 0, 2));
        $this->assertSame([720, 540], array_slice(getimagesize(public_path($big->thumb_path)), 0, 2));
        $this->assertSame(IMAGETYPE_JPEG, getimagesize(public_path($small->path))[2]);   // PNG converted to JPEG
        $this->assertSame([1200, 800], array_slice(getimagesize(public_path($small->path)), 0, 2)); // never enlarged
        $this->assertSame(0, $big->sort_order);

        // Newest event is featured first on the landing page.
        $this->get('/')->assertOk()->assertSeeInOrder(['Science Exhibition', 'Annual Sports Gala 2026']);
    }

    public function test_an_event_needs_a_title_and_a_photo_and_only_images_are_accepted(): void
    {
        $this->asAdmin()->post(route('admin.events.store'), ['title' => ''])->assertSessionHasErrors(['title', 'photos']);
        $this->asAdmin()->post(route('admin.events.store'), [
            'title' => 'Bad', 'photos' => [UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')],
        ])->assertSessionHasErrors('photos.0');
        $this->assertSame(1, SchoolEvent::count());
    }

    public function test_admin_edits_captions_cover_removes_photos_and_hides_an_event(): void
    {
        $this->asAdmin()->post(route('admin.events.store'), ['title' => 'Prize Day', 'is_published' => '1', 'photos' => [$this->photo('1.jpg'), $this->photo('2.jpg'), $this->photo('3.jpg')]]);
        $event = SchoolEvent::where('title', 'Prize Day')->first();
        [$p1, $p2, $p3] = $event->photos;

        $this->asAdmin()->put(route('admin.events.update', $event), [
            'title' => 'Prize Day 2027', 'is_published' => '0',
            'captions' => [$p2->id => 'Head girl receives her award'],
            'cover' => $p2->id, 'remove' => [$p1->id],
            'photos' => [$this->photo('4.jpg')],
        ])->assertRedirect(route('admin.events.edit', $event));

        $event->refresh();
        $this->assertSame('Prize Day 2027', $event->title);
        $this->assertFalse($event->is_published);
        $this->assertCount(3, $event->photos);
        $this->assertSame($p2->id, $event->photos->first()->id);
        $this->assertSame('Head girl receives her award', $event->photos->first()->caption);
        $this->assertNull(EventPhoto::find($p1->id));
        $this->assertFileDoesNotExist(public_path($p1->path));

        // Hidden events stay off the website.
        $this->get('/')->assertDontSee('Prize Day 2027');
    }

    public function test_deleting_an_event_removes_its_uploaded_files_but_never_the_default_photos(): void
    {
        $this->asAdmin()->post(route('admin.events.store'), ['title' => 'Trip', 'photos' => [$this->photo()]]);
        $trip = SchoolEvent::where('title', 'Trip')->first();
        $file = public_path($trip->photos->first()->path);
        $this->assertFileExists($file);

        $this->asAdmin()->delete(route('admin.events.destroy', $trip))->assertRedirect(route('admin.events.index'));
        $this->assertFileDoesNotExist($file);

        $gala = SchoolEvent::where('title', 'Annual Sports Gala 2026')->first();
        $defaults = $gala->photos->pluck('path')->all();
        $this->asAdmin()->delete(route('admin.events.destroy', $gala));
        foreach ($defaults as $path) {
            $this->assertFileExists(public_path($path));
        }
        $this->assertSame(0, EventPhoto::count());
        $this->get('/')->assertOk()->assertDontSee('id="events"', false);
    }

    public function test_admin_changes_the_section_heading_and_slogan(): void
    {
        $this->asAdmin()->post(route('admin.events.section'), ['heading' => 'Life at DPS', 'slogan' => 'Every day is a chance to shine.'])
            ->assertSessionHas('success');

        $this->assertSame('Life at DPS', SiteSetting::get('events.heading'));
        $this->get('/')->assertSee('Life at DPS')->assertSee('Every day is a chance to shine.');
    }
}
