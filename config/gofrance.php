<?php

/*
|--------------------------------------------------------------------------
| Go France Tours: brand-level configuration
|--------------------------------------------------------------------------
| Anything an editor should change lives in the `settings` table (Admin >
| Site settings). The values below are the defaults used until it is set.
| Values written as [CONFIRM: ...] are placeholders listed in
| docs/reference/CONTENT_TO_CONFIRM.md. Never invent business facts here.
*/

return [

    // Bump when the consent wording or Terms/Privacy change materially.
    'terms_version' => '2026-12-france-draft-1',

    // Stored with every enquiry as evidence. {company} is replaced by the
    // legal company name. DO NOT edit the wording without legal sign-off.
    'consent_text' => 'I agree to the Terms and Conditions and Privacy Policy provided by {company}. '
        .'By providing my phone number, I consent to receive SMS messages from {company} regarding my enquiry, '
        .'booking updates, itinerary updates, reminders, and customer support. Message and data rates may apply. '
        .'Reply STOP to unsubscribe or HELP for assistance. Consent is not a condition of purchase.',

    // First-touch tracking cookie lifetime in days.
    'tracking_days' => 30,
    'tracking_keys' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'utm_device', 'utm_adcreative', 'utm_adposition'],

    // Enquiries allowed per IP per minute / per hour.
    'rate_limit_per_minute' => 3,
    'rate_limit_per_hour' => 10,

    'form_names' => [
        'hero_quiz' => 'Hero quiz',
        'header_modal' => 'Header modal',
        'package_quote' => 'Package quote',
        'package_question' => 'Ask a question',
        'contact' => 'Contact page',
    ],

    'statuses' => ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'],

    // Header mega menus, worded as on gofrancetours.com. Keys are tour type slugs; photos are in public/images/france.
    // The package list under each heading comes from the published packages of that tour type.
    'menus' => [
        'self-drive' => [
            'heading' => 'Discover More Self-Drive Journeys Across France',
            'title' => 'Hidden Gems of Southwest France',
            'text' => 'Discover charming villages, vineyard routes, and authentic regional culture on a thoughtfully designed self-drive journey.',
            'image' => 'menu-self-drive',
        ],
        'chauffeur-driven' => [
            'heading' => 'Explore More Private Chauffeur Journeys Across France',
            'title' => 'Charm of Provence & the French Riviera',
            'text' => 'A refined private journey through sun-drenched villages, vineyard landscapes, and Mediterranean elegance — all with your personal chauffeur.',
            'image' => 'menu-chauffeur-driven',
        ],
        'coach-tours' => [
            'heading' => 'Discover More of France on Our Guided Coach Tours',
            'title' => 'The Art of Living in Paris',
            'text' => 'Go behind the scenes and uncover the secrets of Montmartre’s artists’ quarter and imagine the charmed life of the ‘Sun King’ as you explore Versailles.',
            'image' => 'menu-coach-tours',
        ],
    ],

    // Default site settings (override in admin). Contact details are the ones on gofrancetours.com.
    'defaults' => [
        'brand_name' => 'Go France Tours',
        'company_name' => 'Go France Tours',   // [CONFIRM: legal company name] (Admin > Site settings)
        'tagline' => 'Self drive, chauffeur driven and coach tours of France',
        'phone' => '+19789512191',
        'phone_display' => '+1 978-951-2191',
        'email' => 'marketing@gofrancetours.com',
        'address' => "Kilroys House, Patrick Street, Mullingar, Co. Westmeath, N91 N6CW",
        'facebook_url' => '',     // the source linked Go New Zealand Tours accounts: left blank on purpose
        'instagram_url' => '',
        'youtube_url' => '',
        'notification_emails' => '',
        'gtm_id' => '',
        // Review figures are shown exactly as gofrancetours.com shows them (owner, 2026-12-10).
        'google_rating_enabled' => '1',
        'google_rating' => '4.9',
        'google_reviews_count' => '586',       // reviews section
        'google_reviews_url' => '',
        'recaptcha_site_key' => '',
        'recaptcha_secret_key' => '',
        'modal_discount_percent' => '',
        'footer_text' => '',
        'default_meta_title' => 'Go France Tours | Self Drive, Chauffeur Driven and Coach Tours of France',
        'default_meta_description' => 'Self drive, chauffeur driven and coach tours of France, planned around your dates and budget. Request a free, no-obligation quote.',
        'default_og_image' => '',
        'logo' => '',
        'favicon' => '',
    ],
];
