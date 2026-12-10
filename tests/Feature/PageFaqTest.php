<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\TravelStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Destination, travel style and tour type pages show their own FAQs; everything else shows the general (home) ones. */
class PageFaqTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    public function test_pages_show_their_own_faqs_and_general_pages_do_not(): void
    {
        $normandy = Destination::where('slug', 'normandy')->firstOrFail();
        $style = TravelStyle::where('slug', 'heritage-history')->firstOrFail();
        Faq::create(['destination_id' => $normandy->id, 'question' => 'How far is Normandy?', 'answer' => 'A.']);
        Faq::create(['travel_style_id' => $style->id, 'question' => 'Which castles?', 'answer' => 'B.']);

        $this->get('/destinations/normandy')->assertOk()->assertSee('Questions about Normandy')->assertSee('How far is Normandy?')
            ->assertDontSee('Which castles?')->assertSee('"@type":"FAQPage"', false);
        $this->get('/travel-styles/heritage-history')->assertOk()->assertSee('Which castles?');

        foreach (['/', '/faqs', '/destinations'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('How far is Normandy?')->assertDontSee('Which castles?');
        }
    }

    public function test_a_page_without_its_own_faqs_falls_back_to_the_general_ones(): void
    {
        $general = Faq::home()->firstOrFail();

        $this->get('/destinations/normandy')->assertOk()->assertSee($general->question)->assertDontSee('Questions about Normandy')
            ->assertDontSee('"@type":"FAQPage"', false);
    }

    public function test_admin_can_put_an_faq_on_a_destination_or_style_page(): void
    {
        $admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'correct-horse-battery']);
        $style = TravelStyle::where('slug', 'heritage-history')->firstOrFail();

        Faq::create(['destination_id' => Destination::where('slug', 'normandy')->value('id'), 'question' => 'How far?', 'answer' => 'A.']);
        $this->actingAs($admin, 'admin')->get('/admin/faqs/create')->assertOk()->assertSee('Destination: Normandy')->assertSee('Travel style: Heritage');
        $this->actingAs($admin, 'admin')->get('/admin/faqs')->assertOk()->assertSee('Destination: Normandy');

        $this->actingAs($admin, 'admin')->post('/admin/faqs', ['question' => 'Slow Q?', 'answer' => 'A.', 'place' => "travel_style_id:{$style->id}", 'is_active' => '1'])
            ->assertRedirect('/admin/faqs');
        $faq = Faq::where('question', 'Slow Q?')->firstOrFail();
        $this->assertSame($style->id, $faq->travel_style_id);
        $this->assertNull($faq->destination_id);
        $this->actingAs($admin, 'admin')->get("/admin/faqs/{$faq->id}/edit")->assertOk()->assertSee('value="travel_style_id:'.$style->id.'" selected', false);

        // Back to the home page.
        $this->actingAs($admin, 'admin')->put("/admin/faqs/{$faq->id}", ['question' => 'Slow Q?', 'answer' => 'A.', 'place' => '', 'is_active' => '1'])->assertRedirect();
        $this->assertNull($faq->fresh()->travel_style_id);

        $this->actingAs($admin, 'admin')->post('/admin/faqs', ['question' => 'X', 'answer' => 'Y', 'place' => 'destination_id:99999'])->assertSessionHasErrors('place');
    }
}
