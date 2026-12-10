<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Package;
use App\Models\TourType;
use App\Models\TravelStyle;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The catalogue copied from gofrancetours.com (database/seeders/data/source/packages.json) is complete. */
class PackageContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_has_the_tour_types_destinations_styles_and_packages(): void
    {
        $this->seedContent();

        $this->assertSame(['self-drive', 'chauffeur-driven', 'coach-tours'], TourType::orderBy('sort')->pluck('slug')->all());
        $this->assertSame(['paris', 'normandy', 'loire-valley', 'champagne-alsace', 'bordeaux-dordogne', 'provence-riviera'], Destination::orderBy('sort')->pluck('slug')->all());
        $this->assertSame(8, TravelStyle::count());
        $this->assertSame(17, Package::count());

        foreach (Package::all() as $p) {
            $this->assertFalse($p->is_sample, $p->slug);
            $this->assertNotEmpty($p->highlightItems(), $p->slug);
            $this->assertNotEmpty($p->itinerary, $p->slug);
            $this->assertNotEmpty($p->inclusions, $p->slug);
            $this->assertNotEmpty($p->overnights, $p->slug);
            $this->assertGreaterThan(0, (float) $p->price_from, $p->slug);
            $this->assertDoesNotMatchRegularExpression('/new zealand|ireland|scotland/i', json_encode($p->only(['title', 'summary', 'description', 'inclusions'])), $p->slug);
        }
    }

    public function test_package_page_shows_itinerary_highlights_overnights_and_inclusions(): void
    {
        $this->seedContent();
        $p = Package::where('slug', 'a-grand-french-escape')->firstOrFail();

        $this->get($p->url())->assertOk()->assertSee($p->title)->assertSee($p->itinerary[0]['title'])->assertSee('Tour Highlights')
            ->assertSee('Overnights')->assertSee('Package Includes')->assertSee('Enquire Now')->assertSee('$3,594');
    }

    public function test_reseeding_never_overwrites_admin_edits(): void
    {
        $this->seedContent();
        $p = Package::firstOrFail();
        $p->update(['title' => 'Edited in the admin']);

        $this->seed(CatalogSeeder::class);
        $this->assertSame('Edited in the admin', $p->fresh()->title);
    }
}
