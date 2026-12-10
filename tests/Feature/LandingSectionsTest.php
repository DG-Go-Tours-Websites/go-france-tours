<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingSectionsTest extends TestCase
{
    use RefreshDatabase;

    /** Renders every copied landing page, so a broken section view cannot go live unnoticed. */
    public function test_every_copied_landing_page_renders(): void
    {
        $files = glob(database_path('seeders/data/source/landings/*.php'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $data = require $file;
            $slug = basename($file, '.php');
            Page::updateOrCreate(['slug' => "t-$slug"], [
                'key' => "t-$slug", 'title' => $slug, 'template' => 'landing', 'data' => ['sections' => $data['sections']],
            ]);

            $this->get("/t-$slug")->assertOk();
        }
    }

    public function test_survey_image_icons_are_shown_as_images_not_as_text(): void
    {
        $step = \App\Models\QuizStep::create(['key' => 'time_of_year', 'question' => 'When?', 'type' => 'tiles', 'sort' => 1, 'is_active' => true]);
        $step->options()->create(['label' => 'Spring', 'icon' => '/images/france/quiz/spring.png', 'sort' => 1, 'is_active' => true]);

        $view = $this->blade('<x-hero-survey/>');

        $view->assertSee('<img src="/images/france/quiz/spring.png"', false);
        $view->assertDontSee('>/images/france/quiz/spring.png<', false);
    }
}
