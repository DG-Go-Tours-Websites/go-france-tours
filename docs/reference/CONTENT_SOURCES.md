# Content sources (gofrancetours.com)

Source: https://gofrancetours.com/ (WordPress + Elementor), read from its pages and public REST API on 2026-12-10. Text is copied as written (entities, whitespace and page-builder markup normalised). The owner of this project confirms they hold the rights to the source content and images. Data: `database/seeders/data/source/{packages,posts,content}.json` and `landings/*.php`; extraction scripts: `scripts/source-import/`. `php artisan source:import` loads it and downloads the photos once into `storage/app/source-cache`.

## Pages
| Source | Here | How |
|---|---|---|
| / | / | home.blade.php |
| /self-drive/ | /tours/self-drive | landings/self-drive.php |
| /chauffeur-driven/ | /tours/chauffeur-driven | landings/chauffeur-driven.php |
| /coach-tours/ | /tours/coach-tours | landings/coach-tours.php |
| /why-us/ | /why-us | landings/why-us.php |
| /escorted-tours/ | /escorted-tours | landings/ |
| /group-tours/ | /group-tours | landings/ |
| /honeymoon-tours/ | /honeymoon-tours | landings/ |
| /luxury-tours/ | /luxury-tours | landings/ |
| /private-tours/ | /private-tours | landings/ |
| /small-group-tours/ | /small-group-tours | landings/ |
| /about-us/ | /about | pages/about |
| /meet-our-team/ | /meet-our-team | Admin > Team |
| /testimonials/ | /testimonials | Admin > Testimonials |
| /frequently-asked-questions/ | /faqs | Admin > FAQs |
| /contact-us/ | /contact | pages/contact |
| /blog/ | /blogs | Admin > Travel guides |
| /thank-you/ | /thank-you | pages/thank-you |
| Terms / Privacy | /terms-and-conditions, /privacy-policy | content.json `legal` |

## Packages
| Source | Here | Tour type | Days | Was | From (USD) |
|---|---|---|---|---|---|
| https://gofrancetours.com/package/paris-to-the-chateaux-of-the-loire/ | /packages/paris-to-the-chateaux-of-the-loire | coach-tours | 8 | 2656 | 2259 |
| https://gofrancetours.com/package/paris-and-the-sunlit-riviera-2/ | /packages/paris-and-the-sunlit-riviera-2 | coach-tours | 9 | 3250 | 2684 |
| https://gofrancetours.com/package/the-art-of-living-in-paris-2/ | /packages/the-art-of-living-in-paris-2 | coach-tours | 8 | 3550 | 2983 |
| https://gofrancetours.com/package/paris-highlights-champagne/ | /packages/paris-highlights-champagne | chauffeur-driven | 7 | 5305 | 4499 |
| https://gofrancetours.com/package/the-art-of-paris-bordeaux/ | /packages/the-art-of-paris-bordeaux | chauffeur-driven | 7 | 5330 | 4699 |
| https://gofrancetours.com/package/refined-paris-escape-2/ | /packages/refined-paris-escape-2 | chauffeur-driven | 7 | 5330 | 4799 |
| https://gofrancetours.com/package/classic-paris-historic-normandy-2/ | /packages/classic-paris-historic-normandy-2 | chauffeur-driven | 8 | 6750 | 5799 |
| https://gofrancetours.com/package/charm-of-provence-the-french-riviera-2/ | /packages/charm-of-provence-the-french-riviera-2 | chauffeur-driven | 10 | 9000 | 7999 |
| https://gofrancetours.com/package/bordeaux-dordogne-wine-country-road-trip/ | /packages/bordeaux-dordogne-wine-country-road-trip | self-drive | 5 | 4900 | 4399 |
| https://gofrancetours.com/package/sparkling-champagne-to-alsace-journey/ | /packages/sparkling-champagne-to-alsace-journey | self-drive | 5 | 3850 | 3199 |
| https://gofrancetours.com/package/chateaux-vineyards-of-western-france/ | /packages/chateaux-vineyards-of-western-france | self-drive | 8 | 4250 | 3699 |
| https://gofrancetours.com/package/luxury-france-driving-holiday/ | /packages/luxury-france-driving-holiday | self-drive | 11 | 8150 | 7199 |
| https://gofrancetours.com/package/from-city-lights-to-lavender-fields/ | /packages/from-city-lights-to-lavender-fields | self-drive | 8 | 4656 | 4199 |
| https://gofrancetours.com/package/from-eiffel-to-the-mediterranean-2/ | /packages/from-eiffel-to-the-mediterranean-2 | self-drive | 11 | 5050 | 4293 |
| https://gofrancetours.com/package/france-at-your-pace-self-drive-adventure-2/ | /packages/france-at-your-pace-self-drive-adventure-2 | self-drive | 10 | 4975 | 4387 |
| https://gofrancetours.com/package/hidden-gems-of-southwest-france-2/ | /packages/hidden-gems-of-southwest-france-2 | self-drive | 10 | 4860 | 4354 |
| https://gofrancetours.com/package/a-grand-french-escape/ | /packages/a-grand-french-escape | coach-tours | 13 | 4275 | 3594 |

## Blog posts
| Source | Here | Published |
|---|---|---|
| https://gofrancetours.com/discover-france-the-relaxed-way-the-benefits-of-coach-travel/ | /blogs/discover-france-the-relaxed-way-the-benefits-of-coach-travel | 2026-02-13 |
| https://gofrancetours.com/guided-coach-tours-in-france-comfort-convenience-and-culture/ | /blogs/guided-coach-tours-in-france-comfort-convenience-and-culture | 2026-02-13 |
| https://gofrancetours.com/why-coach-tours-are-the-easiest-way-to-see-france/ | /blogs/why-coach-tours-are-the-easiest-way-to-see-france | 2026-02-13 |
| https://gofrancetours.com/stress-free-france-the-benefits-of-a-chauffeur-driven-journey/ | /blogs/stress-free-france-the-benefits-of-a-chauffeur-driven-journey | 2026-02-13 |
| https://gofrancetours.com/explore-france-in-comfort-why-chauffeur-driven-tours-are-worth-it/ | /blogs/explore-france-in-comfort-why-chauffeur-driven-tours-are-worth-it | 2026-02-13 |
| https://gofrancetours.com/the-luxury-of-private-chauffeur-travel-in-france/ | /blogs/the-luxury-of-private-chauffeur-travel-in-france | 2026-02-13 |
| https://gofrancetours.com/the-freedom-of-self-drive-travel-in-france-without-the-stress/ | /blogs/the-freedom-of-self-drive-travel-in-france-without-the-stress | 2026-02-13 |
| https://gofrancetours.com/scenic-routes-through-france-travel-at-your-own-pace/ | /blogs/scenic-routes-through-france-travel-at-your-own-pace | 2026-02-13 |
| https://gofrancetours.com/why-a-self-drive-tour-is-the-best-way-to-explore-france/ | /blogs/why-a-self-drive-tour-is-the-best-way-to-explore-france | 2026-02-12 |
| https://gofrancetours.com/france-beyond-the-postcard-experiences-you-wont-want-to-miss/ | /blogs/france-beyond-the-postcard-experiences-you-wont-want-to-miss | 2025-10-02 |
| https://gofrancetours.com/why-a-curated-france-tour-is-the-smarter-way-to-travel/ | /blogs/why-a-curated-france-tour-is-the-smarter-way-to-travel | 2025-10-02 |
| https://gofrancetours.com/from-paris-to-provence-what-makes-france-so-unforgettable/ | /blogs/from-paris-to-provence-what-makes-france-so-unforgettable | 2025-10-02 |

## Redirects (301, `routes/web.php` and `PageController@show`)
`/about-us`, `/contact-us`, `/frequently-asked-questions`, `/faq`, `/blog`, `/privacy-policies`, `/self-drive`, `/chauffeur-driven`, `/coach-tours`, `/package/{slug}`, `/packages/tour-type-*` and price archives, `/team/{slug}`, post addresses at `/{slug}`, old home and landing drafts (`/home-old`, `/home-new`, `/landing-page`) and WordPress archives.

## Not copied
Tracking codes, analytics IDs, keys, the ClickCease script and the chat widget; single team profile pages; WordPress archives; the draft home pages.

## Differences from the source
- The campaign pages' pop-up text is not copied. Their band after the itineraries uses each source page's "... Journeys Across France" wording.
- Other-brand (New Zealand / Ireland) wording was replaced with France wording (owner, 2026-12-10).
- The 1800 number is not shown and social links are blank (owner).
- Duplicate reviews are published once.
- Mega menus: the Self Drive panel is full width like the others (the source's runs off the right edge of the screen); its feature card links to Self Drive (the source links it to Chauffeur Driven); "View More Packges" is spelled "Packages". Menu photos come from the source's uploads (`public/images/france/menu-*.webp`).
