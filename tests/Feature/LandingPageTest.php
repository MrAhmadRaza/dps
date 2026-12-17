<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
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
}
