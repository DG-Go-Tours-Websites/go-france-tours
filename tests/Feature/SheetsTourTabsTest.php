<?php

namespace Tests\Feature;

use App\Jobs\SyncEnquiryToSheet;
use App\Models\Enquiry;
use App\Models\Package;
use App\Models\Setting;
use App\Services\SheetsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SheetsTourTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    private function enquiry(string $form, ?Package $package = null): Enquiry
    {
        return Enquiry::create([
            'form_name' => $form, 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com', 'phone_country' => '+1', 'phone_e164' => '+15551234567',
            'consent_given' => true, 'consent_text' => 'x', 'terms_version' => 'v', 'consented_at' => now(), 'ghl_status' => 'off',
            'package_id' => $package?->id, 'package_name' => $package?->title,
        ]);
    }

    private function packageOf(string $slug): Package
    {
        return Package::whereHas('tourType', fn ($q) => $q->where('slug', $slug))->firstOrFail();
    }

    public function test_package_enquiries_go_to_the_tab_of_their_tour_type(): void
    {
        foreach (['self-drive' => 'Self Drive', 'chauffeur-driven' => 'Chauffeur Driven', 'coach-tours' => 'Coach Tours'] as $slug => $tab) {
            $p = $this->packageOf($slug);
            // whichever form it came from
            foreach (['package_quote', 'package_question', 'header_modal'] as $form) {
                $this->assertSame($tab, SheetsService::tabFor($this->enquiry($form, $p)), "{$form} on a {$tab} package");
            }
        }
    }

    public function test_enquiries_without_a_package_keep_the_tab_of_their_form(): void
    {
        $this->assertSame('Hero quiz', SheetsService::tabFor($this->enquiry('hero_quiz')));
        $this->assertSame('Get a Quote', SheetsService::tabFor($this->enquiry('header_modal')));
        $this->assertSame('Contact', SheetsService::tabFor($this->enquiry('contact')));
        $this->assertSame('Ask a Question', SheetsService::tabFor('package_question'));
    }

    public function test_the_package_name_is_a_column_right_after_the_form_on_those_tabs(): void
    {
        $p = Package::where('title', 'Luxury France Driving Holiday')->firstOrFail();
        $row = app(SheetsService::class)->row($this->enquiry('package_quote', $p));

        $this->assertSame('Luxury France Driving Holiday', $row['Package']);
        $this->assertSame(['Enquiry ID', 'Submitted (UTC)', 'Form', 'Package'], array_slice(array_keys($row), 0, 4));
        // the same columns as every other tab, only in a friendlier order
        $this->assertEqualsCanonicalizing(SheetsService::HEADERS, array_keys($row));
    }

    public function test_the_job_posts_a_package_enquiry_to_the_self_drive_tab(): void
    {
        Setting::put('sheets_webhook_url_enc', Crypt::encryptString('https://script.google.com/macros/s/AKfycbxTEST123/exec'));
        Setting::put('sheets_enabled', '1');
        Http::fake(['script.google.com/*' => Http::response(['ok' => true])]);

        $p = Package::where('title', 'Luxury France Driving Holiday')->firstOrFail();
        $e = $this->enquiry('package_quote', $p);
        (new SyncEnquiryToSheet($e->id))->handle(app(SheetsService::class));

        Http::assertSent(fn ($r) => $r['tab'] === 'Self Drive' && $r['fields']['Package'] === 'Luxury France Driving Holiday');
        $this->assertSame('synced', $e->fresh()->sheet_status);
    }
}
