<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The header copies gofrancetours.com: Home, Self Drive, Chauffeur Driven, Coach Tours, FAQs, About Us, Contact Us. */
class MainMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_matches_the_source_order(): void
    {
        $this->seedContent();
        $html = $this->get('/about')->assertOk()->getContent();

        $desktop = substr($html, strpos($html, 'aria-label="Main"'));
        $order = array_map(fn ($l) => strpos($desktop, $l), ['>Home</a>', '>Self Drive</a>', '>Chauffeur Driven</a>', '>Coach Tours</a>', '>FAQs</a>', '>About Us</a>', '>Contact Us</a>']);
        $this->assertSame($order, array_values(array_filter($order, 'is_int')), 'every item is there');
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order, 'in the source order');

        foreach (['menu-self-drive', 'menu-chauffeur-driven', 'menu-coach-tours', 'menu-about', 'mobile-menu'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
        foreach (['View More Packages', 'A Grand French Escape', 'Why Us', 'Meet Our Team', 'Testimonials', 'Blogs',
            'Discover More Self-Drive Journeys Across France', 'Explore More Private Chauffeur Journeys Across France',
            'Discover More of France on Our Guided Coach Tours', 'menu-self-drive.webp', 'menu-team.webp'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_campaign_pages_show_only_the_logo_and_the_quote_button(): void
    {
        $this->seedContent();
        $this->get('/private-tours')->assertOk()->assertSee('Get Quote Now!')->assertDontSee('aria-label="Main"', false);
        $this->get('/why-us')->assertOk()->assertSee('aria-label="Main"', false);
    }
}
