<?php

namespace Database\Seeders;

use App\Support\SourceContent;
use Illuminate\Database\Seeder;

/** FAQs, reviews, team, travel guides and landing pages copied from gofrancetours.com. Safe to run again. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $content = SourceContent::offline();
        $content->faqs();
        $content->testimonials();
        $content->team();
        $content->posts();
        $content->landings();
    }
}
