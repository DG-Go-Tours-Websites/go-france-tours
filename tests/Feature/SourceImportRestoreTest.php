<?php

namespace Tests\Feature;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SourceImportRestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_restores_missing_photo_files_under_the_same_path(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        $media = Media::create([
            'path' => 'media/lost-abc123', 'original_name' => 'public:images/france/type-self-drive.webp',
            'alt' => 'Lost', 'width' => 480, 'height' => 320, 'widths' => [480], 'bytes' => 1,
        ]);

        $this->artisan('source:import', ['--only' => 'faqs'])->assertSuccessful();

        $media->refresh();
        $this->assertSame('media/lost-abc123', $media->path);
        foreach ($media->widths as $w) {
            Storage::disk('public')->assertExists("media/lost-abc123-{$w}.webp");
        }
    }
}
