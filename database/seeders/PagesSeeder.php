<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\SourceContent;
use Illuminate\Database\Seeder;

/** The structured pages (home, about, contact, legal ...). Text is copied from gofrancetours.com. */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        $legal = SourceContent::json('content.json')['legal'];

        $pages = [
            'home' => ['title' => 'Home', 'content' => null, 'data' => [],
                'seo_title' => 'Go France Tours | Self Drive, Chauffeur Driven and Coach Tours of France',
                'meta_description' => 'Thoughtfully curated self drive, chauffeur driven and coach tours of France. Complete the survey for exclusive access to our top package deals.'],
            'about' => ['title' => 'About Us', 'content' => '<p>At Go France Tours, we specialize in thoughtfully crafted journeys across one of the world’s most captivating destinations. From iconic cities to charming regions and hidden corners, our tours are designed to immerse you in the true spirit of France.</p>'
                .'<p>Whether you prefer the freedom of a self-drive itinerary, the ease of a chauffeur-driven journey, or the comfort of a well-planned coach tour, we make traveling through France seamless and enjoyable. Our goal is simple: to help you experience France beyond the postcard and enjoy a journey that feels personal, effortless, and truly memorable.</p>',
                'seo_title' => 'About Us | Go France Tours', 'meta_description' => 'We’re here to make your France journey smooth, inspiring, and truly unforgettable.'],
            'team' => ['title' => 'Meet Our Team', 'content' => '<p>Meet the travel specialists who design and support your France journey from start to finish.</p>', 'data' => [],
                'seo_title' => 'Meet Our Team | Go France Tours', 'meta_description' => 'Meet the travel specialists who design and support your France journey from start to finish.'],
            'contact' => ['title' => 'Contact Us', 'content' => '<p>Have questions about a tour or need help with your booking? Our experienced travel team is here to support you every step of the way.</p>',
                'seo_title' => 'Contact Us | Go France Tours', 'meta_description' => 'Have questions or need help planning your trip? Our team is here to assist you every step of the way.'],
            'terms' => ['title' => 'Terms and Conditions', 'content' => $legal['terms'], 'seo_title' => 'Terms and Conditions', 'meta_description' => 'Terms and Conditions for using this website and booking with Go France Tours.'],
            'privacy' => ['title' => 'Privacy Policy', 'content' => $legal['privacy'], 'seo_title' => 'Privacy Policy', 'meta_description' => 'How Go France Tours collects, uses and protects your personal information.'],
            'thank-you' => ['title' => 'Thank you', 'content' => null, 'data' => [], 'seo_title' => 'Thank you for your enquiry', 'meta_description' => '', 'noindex' => true],
        ];

        foreach ($pages as $key => $p) {
            Page::firstOrCreate(['key' => $key], $p);
        }
    }
}
