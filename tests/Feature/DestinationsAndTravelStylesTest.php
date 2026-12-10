<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Destination;
use App\Models\Package;
use App\Models\TravelStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestinationsAndTravelStylesTest extends TestCase
{
    use RefreshDatabase;

    public function test_destinations_overview_and_page_show_their_packages(): void
    {
        $this->seedContent();
        $d = Destination::where('slug', 'normandy')->firstOrFail();

        $this->get('/destinations')->assertOk()->assertSee('Destinations in France')->assertSee(route('destinations.show', 'normandy'));
        $this->get('/destinations/normandy')->assertOk()->assertSee('Normandy Tours')->assertSee('More to explore')
            ->assertViewHas('packages', fn ($l) => $l->contains('id', Package::published()->listedOn($d)->firstOrFail()->id));
    }

    public function test_destinations_overview_shows_testimonials(): void
    {
        $this->seedContent();
        \App\Models\Testimonial::forceCreate(['name' => 'Test Traveler', 'quote' => 'Test quote for the destinations page.', 'is_active' => true, 'is_placeholder' => false, 'sort' => 0]);

        $this->get('/destinations')->assertOk()->assertSee('Test quote for the destinations page.');
    }

    public function test_every_destination_and_travel_style_lists_a_package(): void
    {
        $this->seedContent();
        foreach (Destination::all() as $d) {
            $this->assertGreaterThan(0, Package::published()->listedOn($d)->count(), $d->name);
        }
        foreach (TravelStyle::all() as $s) {
            $this->assertGreaterThan(0, $s->packages()->count(), $s->name);
        }
    }

    public function test_travel_style_pages_list_only_their_packages(): void
    {
        $this->seedContent();
        $style = TravelStyle::where('slug', 'wellness-creative-retreats')->firstOrFail();
        $in = $style->packages()->published()->firstOrFail();
        $out = Package::published()->whereDoesntHave('travelStyles', fn ($q) => $q->whereKey($style->id))->firstOrFail();

        $this->get('/travel-styles')->assertOk()->assertSee('Travel Styles')->assertSee('Heritage &amp; History', false);
        $this->get('/travel-styles/wellness-creative-retreats')->assertOk()->assertSee($in->title)->assertDontSee('&amp;amp;', false)
            ->assertViewHas('packages', fn ($list) => $list->contains('id', $in->id) && ! $list->contains('id', $out->id));
        $this->get('/travel-styles/nope')->assertNotFound();
    }

    public function test_sitemap_links_destinations_and_travel_styles(): void
    {
        $this->seedContent();
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('destinations.index'))->assertSee(route('travel-styles.show', 'heritage-history'));
    }

    public function test_admin_manages_travel_styles_and_ticks_packages_into_them(): void
    {
        $this->seedContent();
        $editor = AdminUser::create(['name' => 'E', 'email' => 'e@example.com', 'password' => 'correct-horse-battery', 'role' => 'editor']);
        $this->actingAs($editor, 'admin');

        $this->get('/admin/travel-styles')->assertOk()->assertSee('Heritage &amp; History', false);
        $this->post('/admin/travel-styles', ['name' => 'Family', 'tagline' => 'All ages', 'highlights' => "Kid-friendly stops\nShorter drives", 'is_active' => '1'])
            ->assertRedirect('/admin/travel-styles');
        $family = TravelStyle::where('slug', 'family')->first();
        $this->assertSame('All ages', $family->tagline);

        $p = Package::first();
        $this->put("/admin/packages/{$p->id}", ['title' => $p->title, 'tour_type_id' => $p->tour_type_id, 'destination_id' => $p->destination_id,
            'nights' => $p->nights, 'currency' => 'USD', 'is_published' => '1', 'travel_styles' => [$family->id]])->assertSessionHasNoErrors();
        $this->assertSame([$family->id], $p->fresh()->travelStyles->pluck('id')->all());
        $this->get('/travel-styles/family')->assertOk()->assertSee($p->title);

        $this->put("/admin/destinations/{$p->destination_id}", ['name' => $p->destination->name, 'tagline' => 'New line', 'places' => "Somewhere: nice", 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('New line', $p->destination->fresh()->tagline);

        $this->delete("/admin/travel-styles/{$family->id}")->assertRedirect('/admin/travel-styles');
        $this->assertNotNull($p->fresh());
        $this->assertCount(0, $p->fresh()->travelStyles);
    }

    public function test_a_package_can_be_featured_on_extra_destinations_from_the_package_form(): void
    {
        $this->seedContent();
        $admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'correct-horse-battery', 'role' => 'admin']);
        $this->actingAs($admin, 'admin');
        $p = Package::published()->first();
        $other = Destination::where('id', '!=', $p->destination_id)->first();
        $style = TravelStyle::first();
        $base = ['title' => $p->title, 'tour_type_id' => $p->tour_type_id, 'destination_id' => $p->destination_id, 'nights' => $p->nights, 'currency' => 'USD', 'is_published' => '1'];

        $this->get("/admin/packages/{$p->id}/edit")->assertOk()->assertSee('Where this package is featured');
        // the main destination is ignored if ticked; only extra ones are stored
        $this->put("/admin/packages/{$p->id}", $base + ['featured_destinations' => [$p->destination_id, $other->id], 'travel_styles' => [$style->id]])->assertSessionHasNoErrors();
        $this->assertSame([$other->id], $p->fresh()->featuredDestinations->pluck('id')->all());

        $this->get("/destinations/{$other->slug}")->assertViewHas('packages', fn ($l) => $l->contains('id', $p->id));
        $this->get('/packages?destination='.$other->slug)->assertViewHas('packages', fn ($l) => $l->contains('id', $p->id));
        $this->get('/destinations')->assertViewHas('destinations', fn ($ds) => $ds->firstWhere('id', $other->id)->packages_count === Package::published()->listedOn($other)->count());

        // unticking removes it again
        $this->put("/admin/packages/{$p->id}", $base)->assertSessionHasNoErrors();
        $this->assertCount(0, $p->fresh()->featuredDestinations);
        $this->assertCount(0, $p->fresh()->travelStyles);
        $this->get("/destinations/{$other->slug}")->assertViewHas('packages', fn ($l) => ! $l->contains('id', $p->id));
    }

    public function test_destination_and_travel_style_forms_tick_packages_in_and_out(): void
    {
        $this->seedContent();
        $admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'correct-horse-battery', 'role' => 'admin']);
        $this->actingAs($admin, 'admin');

        // travel style: the ticks are exactly its packages
        $style = TravelStyle::where('slug', 'adventure-active-tours')->first();
        [$a, $b] = Package::orderBy('id')->take(2)->get()->all();
        $this->get("/admin/travel-styles/{$style->id}/edit")->assertOk()->assertSee('Packages on this travel style')->assertSee($a->title);
        $this->put("/admin/travel-styles/{$style->id}", ['name' => $style->name, 'is_active' => '1', 'package_picker' => '1', 'package_ids' => [$a->id, $b->id]])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $style->fresh()->packages->pluck('id')->all());
        $this->put("/admin/travel-styles/{$style->id}", ['name' => $style->name, 'is_active' => '1', 'package_picker' => '1'])->assertSessionHasNoErrors();
        $this->assertCount(0, $style->fresh()->packages);

        // destination: own packages are always listed; only extra ones are stored as featured
        $dest = Package::whereNotNull('destination_id')->first()->destination;
        $own = Package::where('destination_id', $dest->id)->first();
        $extra = Package::all()->first(fn ($p) => $p->destination_id !== $dest->id);
        $this->get("/admin/destinations/{$dest->id}/edit")->assertOk()->assertSee('(main destination)');
        $this->put("/admin/destinations/{$dest->id}", ['name' => $dest->name, 'is_active' => '1', 'package_picker' => '1', 'package_ids' => [$own->id, $extra->id]])->assertSessionHasNoErrors();
        $this->assertSame([$extra->id], $dest->fresh()->featuredPackages->pluck('id')->all());
        $this->get("/destinations/{$dest->slug}")->assertViewHas('packages', fn ($l) => $l->contains('id', $extra->id) && $l->contains('id', $own->id));
    }
}
