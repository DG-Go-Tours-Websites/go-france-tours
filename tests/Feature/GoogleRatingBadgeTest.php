<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleRatingBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    private function admin(): AdminUser
    {
        return AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'correct-horse-battery', 'role' => 'admin']);
    }

    public function test_the_badge_shows_only_when_switched_on_with_a_rating(): void
    {
        // default: the figures gofrancetours.com shows (182+ in the hero, 586+ over the reviews)
        $this->get('/')->assertOk()->assertSee('182+ reviews on Google')->assertSee('586+ Reviews on Google');

        Setting::put('google_rating_enabled', '0'); Setting::flush();   // switched off: hidden
        $this->get('/')->assertDontSee('reviews on Google')->assertDontSee('Reviews on Google');
    }

    public function test_admin_can_show_the_badge_with_their_rating_and_it_links_to_the_reviews(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->put('/admin/settings', ['google_rating_enabled' => '1', 'google_rating' => '4.8', 'google_reviews_url' => 'https://g.page/r/example'])
            ->assertRedirect('/admin/settings');

        $this->get('/')->assertOk()->assertSee('href="https://g.page/r/example"', false);
        $this->get(\App\Models\Package::published()->firstOrFail()->url())->assertOk()->assertSee('4.8/5');
    }

    public function test_turning_it_on_without_a_rating_is_ignored_and_bad_ratings_are_rejected(): void
    {
        $this->actingAs($this->admin(), 'admin')->put('/admin/settings', ['google_rating_enabled' => '1', 'google_rating' => ''])->assertRedirect('/admin/settings');
        $this->assertSame('0', Setting::get('google_rating_enabled'));

        $this->put('/admin/settings', ['google_rating_enabled' => '1', 'google_rating' => '7'])->assertSessionHasErrors('google_rating');
        $this->put('/admin/settings', ['google_rating_enabled' => '1', 'google_rating' => '4.9', 'google_reviews_url' => 'not a url'])->assertSessionHasErrors('google_reviews_url');
    }
}
