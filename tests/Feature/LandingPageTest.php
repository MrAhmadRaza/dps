<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_leadership_is_shown_in_order_above_the_principals_message(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'id="leadership"',
                config('school.leadership.0.name'),
                config('school.leadership.1.name'),
                'id="principal"',
            ], false);
    }

    public function test_leadership_photos_exist(): void
    {
        foreach (config('school.leadership') as $leader) {
            $this->assertFileExists(public_path('frontend_assets/img/' . $leader['photo'] . '.jpg'));
        }
    }

    public function test_leadership_is_hidden_when_the_list_is_empty(): void
    {
        config(['school.leadership' => []]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="leadership"', false)
            ->assertDontSee('href="#leadership"', false);
    }

    public function test_social_links_are_hidden_until_they_are_configured(): void
    {
        config(['school.whatsapp' => '', 'school.social' => ['facebook' => '', 'instagram' => '', 'youtube' => '']]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('wa.me', false)
            ->assertDontSee('dps-footer-social', false);

        config(['school.social.facebook' => 'https://www.facebook.com/example']);

        $this->get('/')
            ->assertSee('https://www.facebook.com/example', false)
            ->assertDontSee('fa-instagram', false);
    }
}
