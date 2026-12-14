<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Testimonial;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pages, reviews, FAQs and team copied from gofrancetours.com. */
class SourcePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_page_shows_its_sections_and_packages_in_order(): void
    {
        $this->seedContent();

        $this->get('/private-tours')->assertOk()->assertSeeInOrder(['Best Value <em>Private Tours</em> in France', 'Experience France on Your Terms', 'Paris Highlights', 'Frequently Asked Questions'], false)
            ->assertSee('"@type":"FAQPage"', false)->assertDontSee('Coach Travel</h2>', false);
    }

    public function test_only_the_three_confirmed_reviews_are_published(): void
    {
        $this->seedContent();

        $this->assertSame(['Laura T.', 'Robert K.', 'Emily R.'], Testimonial::active()->pluck('name')->all());
        $this->assertGreaterThan(0, Testimonial::where('is_active', false)->count(), 'landing page reviews wait for the owner');
    }

    public function test_faqs_are_grouped_as_on_the_source(): void
    {
        $this->seedContent();
        $this->get('/faqs')->assertOk()->assertSeeInOrder(['General Information', 'Booking &amp; Payments'], false);
    }

    public function test_reseeding_keeps_admin_edits_to_pages(): void
    {
        $this->seedContent();
        Page::where('slug', 'private-tours')->firstOrFail()->update(['title' => 'Edited']);

        $this->seed(ContentSeeder::class);
        $this->assertSame('Edited', Page::where('slug', 'private-tours')->value('title'));
    }
}
