<?php

namespace App\Support;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Models\TravelStyle;
use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Loads the content copied from gofrancetours.com (database/seeders/data/source/*) into the database. Used twice:
 * by the seeders (offline, photos left empty unless already in the media library) and by `php artisan source:import`
 * (downloads the photos and fills them in).
 *
 * Rows that already exist keep their text, so admin edits survive; only empty photo fields are filled. With
 * $refresh the copied text overwrites what is there.
 */
class SourceContent
{
    private const DATA = 'seeders/data/source/';

    /** Source slugs of the three tour type pages: also our tour type slugs. */
    public const TOUR_PAGES = ['self-drive', 'chauffeur-driven', 'coach-tours'];

    /** Destinations named in the itineraries: slug => [name, words found in a package's overnight stops]. */
    private const DESTINATIONS = [
        'paris' => ['Paris', 'paris'],
        'normandy' => ['Normandy', 'normandy|bayeux|omaha|mont-saint-michel'],
        'loire-valley' => ['Loire Valley', 'loire|amboise'],
        'champagne-alsace' => ['Champagne & Alsace', 'champagne|alsace|strasbourg|colmar|reims'],
        'bordeaux-dordogne' => ['Bordeaux & Dordogne', 'bordeaux|dordogne|sarlat|saint-[eé]milion|m[eé]doc|bergerac'],
        'provence-riviera' => ['Provence & Riviera', 'provence|riviera|\bnice\b|avignon|saint-tropez|aix-en'],
    ];

    /** The source's package "interests": its slug => our travel style name. */
    private const STYLES = [
        'adventure-active-tours' => 'Adventure & Active Tours',
        'classic-driving-tours' => 'Classic Driving Tours',
        'culture-music' => 'Culture & Music',
        'food-whiskey-pub-life' => 'Food, Whiskey & Pub Life',
        'heritage-history' => 'Heritage & History',
        'nature-the-great-outdoors' => 'Nature & The Great Outdoors',
        'romance-relaxation' => 'Romance & Relaxation',
        'wellness-creative-retreats' => 'Wellness & Creative Retreats',
    ];

    /** The three reviews the source shows with a name, place and date (the owner confirmed they are real). */
    private const REVIEWS = [
        ['Laura T.', 'California, USA · March 2024', 'src:2025/09/Laura-T.png', 'The chauffeur-driven tour was outstanding. Having a professional handle the driving while sharing local insight made the trip feel relaxed and special. We saw iconic places and enjoyed quieter moments we didn’t expect. It was a truly comfortable way to experience France.'],
        ['Robert K.', 'Toronto, Canada · August 2024', 'src:2025/09/Robert-K.png', 'Our coach tour through France was smooth from start to finish. Hotels, transfers, and daily plans were well organized, which made the whole experience stress-free. We covered a lot without feeling rushed and enjoyed every stop along the way.'],
        ['Emily R.', 'London, UK · April 2024', 'src:2025/09/Emily-R.png', 'Our France self-drive tour was perfectly planned. The route, hotels, and pacing felt effortless, and we loved exploring smaller towns we never would have found on our own. Everything worked exactly as promised. We’d book with Go France Tours again without hesitation.'],
    ];

    /** @param Closure(string $ref, string $alt): ?string $image "src:..." or "public:..." -> stored media path */
    public function __construct(private Closure $image, private bool $refresh = false)
    {
    }

    /** The seeders' version: only photos that are already in the media library. */
    public static function offline(): self
    {
        return new self(fn (string $ref) => Media::where('original_name', $ref)->value('path'));
    }

    public static function json(string $file): array
    {
        return json_decode(File::get(database_path(self::DATA.$file)), true);
    }

    private function photo(?string $ref, string $alt = ''): ?string
    {
        if (! $ref) {
            return null;
        }

        return str_starts_with($ref, 'src:') || str_starts_with($ref, 'public:') ? ($this->image)($ref, $alt) : $ref;
    }

    /** Replace every "src:" / "public:" string in a nested array with its media path (null while not downloaded). */
    private function resolve(array $data): array
    {
        array_walk_recursive($data, function (&$v) {
            if (is_string($v) && (str_starts_with($v, 'src:') || str_starts_with($v, 'public:'))) {
                $v = $this->photo($v);
            }
        });

        return $data;
    }

    /** Copy values from $new into the empty places of $old, leaving everything else alone. */
    private static function fillEmpty(array $old, array $new): array
    {
        foreach ($new as $k => $v) {
            if (is_array($v) && is_array($old[$k] ?? null)) {
                $old[$k] = self::fillEmpty($old[$k], $v);
            } elseif (($old[$k] ?? null) === null || $old[$k] === []) {
                $old[$k] = $v;
            }
        }

        return $old;
    }

    // ---------------------------------------------------------------- tour types, destinations, travel styles

    public function tourTypes(): void
    {
        $cards = "Chauffeur-Guided\n3–4 Star Hotels\nExclusive Tours\nCurated Activities"; // the same four on every source card
        $types = [
            'self-drive' => ['Self Drive', 'car', 'Ideal for independent travelers who enjoy flexibility and freedom. Travel at your own pace with a personalized route, rental car, and pre-booked accommodations all arranged for you.',
                'Explore France at your own pace with a self-drive tour designed around you. Travel through iconic regions, charming towns, and lesser-known corners with a rental car, a carefully planned itinerary, and 24/7 support — giving you freedom, confidence, and total peace of mind.',
                "A personalized route\nRental car\nPre-booked accommodations\n24/7 support"],
            'chauffeur-driven' => ['Chauffeur Driven', 'steering', 'A relaxed, premium way to see France. Enjoy the journey while a professional driver handles the roads, logistics, and timing, allowing you to focus on the experience.',
                'Relax and enjoy France without the stress of driving or navigating unfamiliar roads. Our chauffeur-driven tours include a professional local driver who knows the best routes, scenic detours, and cultural highlights. With premium vehicles, a personalized itinerary, and 24/7 support, this is one of the most effortless and comfortable ways to experience France.',
                "A professional local driver\nPremium vehicles\nA personalized itinerary\n24/7 support"],
            'coach-tours' => ['Coach Tours', 'bus', 'Perfect for travelers who prefer a fully organized experience. Travel comfortably by modern coach, with expert planning and professional drivers taking care of every detail.',
                'Discover France on a professionally organized coach tour shared with like-minded travelers. Enjoy comfortable transport, expert guidance, and a well-paced itinerary that covers iconic sights and regional highlights — all without the stress of planning or driving.',
                "Reliable Service\nSeamless Itineraries\nPeace of Mind\nLocal Expertise\n24/7 Support"],
        ];

        $i = 0;
        foreach ($types as $slug => [$name, $icon, $summary, $description, $expect]) {
            $image = $this->photo("public:images/france/type-{$slug}.webp", "{$name} tours in France");
            $type = TourType::withTrashed()->firstOrNew(['slug' => $slug]);
            if (! $type->exists || $this->refresh) {
                $type->fill([
                    'name' => $name, 'icon' => $icon, 'summary' => $summary, 'description' => "<p>{$description}</p>",
                    'highlights' => $expect, 'inclusions' => $cards, 'sort' => $i,
                    'seo_title' => ($slug === 'coach-tours' ? 'Coach Tours' : "{$name} Tours").' of France',
                    'meta_description' => Str::limit($description, 155),
                ]);
            }
            $type->image = $type->image ?: $image;
            $type->save();
            $i++;
        }
    }

    /** Names only: the source has no destination or interest pages, so no descriptions are written for them. */
    public function destinations(): void
    {
        $i = 0;
        foreach (self::DESTINATIONS as $slug => [$name]) {
            Destination::withTrashed()->firstOrCreate(['slug' => $slug], [
                'name' => $name, 'sort' => $i++, 'is_active' => true,
                'seo_title' => "{$name} Tours", 'meta_description' => "France tour packages that stay in {$name}.",
            ]);
        }
    }

    public function travelStyles(): void
    {
        $i = 0;
        foreach (self::STYLES as $slug => $name) {
            TravelStyle::withTrashed()->firstOrCreate(['slug' => $slug], [
                'name' => $name, 'sort' => ++$i, 'is_active' => true,
                'seo_title' => "{$name} in France", 'meta_description' => "France tour packages for travelers interested in {$name}.",
            ]);
        }
    }

    // ---------------------------------------------------------------- packages

    public function packages(): int
    {
        $types = TourType::pluck('id', 'slug');
        $destinations = Destination::pluck('id', 'slug');
        $styles = TravelStyle::pluck('id', 'slug');
        $count = 0;

        foreach (self::json('packages.json') as $i => $p) {
            $pkg = Package::withTrashed()->where('slug', $p['slug'])->first();
            if ($pkg?->trashed() && ! $this->refresh) {
                continue; // deleted in the admin: stays deleted
            }

            $itinerary = array_map(fn ($d) => [
                'title' => $d['title'], 'body' => $d['body'],
                'images' => array_map(fn ($ref) => $this->photo($ref, "{$p['title']}: {$d['title']}"), array_slice($d['images'] ?? [], 0, 2)),
            ], $p['itinerary']);
            $highlights = array_map(fn ($h) => [
                'title' => $h['title'], 'text' => implode("\n", $h['items'] ?? []),
                'image' => $this->photo($h['images'][0] ?? null, "{$p['title']}: {$h['title']}"),
                'image2' => $this->photo($h['images'][1] ?? null, "{$p['title']}: {$h['title']}"),
            ], $p['highlights']);
            $map = $this->photo($p['map'] ?? null, "Route map: {$p['title']}");

            if ($pkg && ! $this->refresh) {
                $pkg->fill([
                    'map_image' => $pkg->map_image ?: $map,
                    'itinerary' => self::fillEmpty($pkg->itinerary ?? [], $itinerary),
                    'highlights' => self::fillEmpty($pkg->highlights ?? [], $highlights),
                ])->save();
            } else {
                // destinations in the order the trip reaches them
                $route = implode(' | ', $p['overnights']);
                $hits = [];
                foreach (self::DESTINATIONS as $slug => [, $words]) {
                    if (isset($destinations[$slug]) && preg_match("~{$words}~iu", $route, $m, PREG_OFFSET_CAPTURE)) {
                        $hits[$destinations[$slug]] = $m[0][1];
                    }
                }
                asort($hits);

                $pkg ??= new Package();
                $pkg->fill([
                    'slug' => $p['slug'], 'title' => $p['title'], 'tour_type_id' => $types[$p['tour_type']],
                    'destination_id' => array_key_first($hits), 'nights' => $p['nights'],
                    'price_from' => $p['price_from'], 'price_was' => $p['price_was'], 'currency' => 'USD',
                    'summary' => Str::limit($p['intro'] ?: $p['summary'], 480),
                    'description' => '<p>'.e($p['summary'] ?: $p['intro']).'</p>',
                    'itinerary' => $itinerary, 'highlights' => $highlights, 'map_image' => $map,
                    'overnights' => $p['overnights'], 'overnight_note' => $p['overnight_note'] ?: null,
                    'inclusions' => $p['includes'], 'exclusions' => [],
                    'booked_total' => $p['booked_total'] ?: null, 'booked_month' => $p['booked_month'] ?: null,
                    'rating' => $p['review_count'] ? 4.9 : null, 'review_count' => $p['review_count'] ?: null,
                    'is_published' => true, 'is_sample' => false, 'is_featured' => false, 'sort' => $i + 1,
                    'seo_title' => $p['title'], 'meta_description' => Str::limit($p['intro'] ?: $p['summary'], 155),
                    'source_url' => $p['url'],
                ]);
                $pkg->save();
                $pkg->trashed() && $pkg->restore();

                $pkg->featuredDestinations()->sync(array_slice(array_keys($hits), 1));
                $pkg->travelStyles()->sync(array_values(array_filter(array_map(fn ($s) => $styles[$s] ?? null, $p['interests']))));
                $count++;
            }

            // cover first, then the first photo of each day
            if ($this->refresh) {
                $pkg->images()->delete();
            }
            if ($pkg->images()->doesntExist()) {
                $refs = array_values(array_unique(array_filter([$p['cover'], ...array_map(fn ($d) => $d['images'][0] ?? null, $p['itinerary'])])));
                $paths = array_values(array_filter(array_map(fn ($ref) => $this->photo($ref, $p['title']), array_slice($refs, 0, 12))));
                foreach ($paths as $n => $path) {
                    $pkg->images()->create(['path' => $path, 'alt' => Media::where('path', $path)->value('alt') ?: $p['title'], 'sort' => $n]);
                }
                if ($paths) {
                    $pkg->update(['og_image' => $paths[0]]);
                }
            }
        }

        // destination and travel style tiles borrow the cover of their first package
        foreach ([Destination::query(), TravelStyle::query()] as $query) {
            foreach ($query->whereNull('image')->get() as $item) {
                $packages = $item instanceof Destination ? Package::published()->listedOn($item) : Package::published()->whereHas('travelStyles', fn ($q) => $q->whereKey($item->id));
                if ($path = $packages->with('images')->get()->map->coverPath()->filter()->first()) {
                    $item->update(['image' => $path]);
                }
            }
        }

        return $count;
    }

    // ---------------------------------------------------------------- posts, team, reviews, FAQs

    /** @param Closure(string $html): ?string $html turns the post body into safe site HTML */
    public function posts(?Closure $html = null): int
    {
        $html ??= fn (string $body) => Html::clean(preg_replace('~<img[^>]*src="src:[^>]*>~', '', $body));
        $categories = ['Coach Tours' => 'Coach Tours', 'Chauffeur-Driven' => 'Chauffeur Driven', 'Self-Drive' => 'Self Drive'];
        $count = 0;

        foreach (self::json('posts.json') as $p) {
            $post = Post::withTrashed()->firstOrNew(['slug' => $p['slug']]);
            $image = $this->photo($p['image'] ?? null, $p['title']);
            if (! $post->exists || $this->refresh) {
                $excerpt = trim(str_replace('[…]', '…', $p['excerpt']));
                $post->fill([
                    'title' => $p['title'], 'excerpt' => Str::limit($excerpt, 480), 'category' => $categories[$p['category']] ?? null,
                    'body' => $html($p['body']), 'is_published' => true, 'published_at' => $p['date'],
                    'seo_title' => $p['title'], 'meta_description' => Str::limit($excerpt, 155),
                ]);
                $count++;
            }
            $post->image = $post->image ?: $image;
            $post->save();
        }

        return $count;
    }

    public function team(): void
    {
        foreach (self::json('content.json')['team'] as $n => $t) {
            $member = TeamMember::withTrashed()->firstOrNew(['name' => $t['name']]);
            if (! $member->exists || $this->refresh) {
                $member->fill([
                    'role' => 'Travel Consultant', 'bio' => str_replace('Go France Tours .', 'Go France Tours.', $t['card']),
                    'sort' => $n + 1, 'is_active' => true, 'facebook_url' => $t['facebook'] ?? null,
                ]);
            }
            $member->image = $member->image ?: $this->photo($t['photo'] ?? null, "{$t['name']}, travel consultant at Go France Tours");
            $member->save();
        }
    }

    public function testimonials(): void
    {
        foreach (self::REVIEWS as $n => [$name, $source, $photo, $quote]) {
            $review = Testimonial::withTrashed()->firstOrNew(['name' => $name]);
            if (! $review->exists || $this->refresh) {
                $review->fill(['quote' => $quote, 'source' => $source, 'is_placeholder' => false, 'is_active' => true, 'sort' => $n + 1]);
            }
            $review->photo = $review->photo ?: $this->photo($photo, $name);
            $review->save();
        }

        // The landing pages' own reviews are stored switched off until the owner confirms them (CONTENT_TO_CONFIRM.md).
        $sort = count(self::REVIEWS);
        $skip = [...array_column(self::REVIEWS, 0), 'Jessica Williams', 'Michael Johnson', 'Emily Davis', 'John Smith'];
        foreach (File::files(database_path(self::DATA.'landings')) as $file) {
            foreach ((require $file->getPathname())['sections'] as $section) {
                foreach ($section['source_reviews'] ?? [] as $r) {
                    if (in_array($r['name'], $skip, true) || Testimonial::where('name', $r['name'])->where('quote', $r['quote'])->exists()) {
                        continue;
                    }
                    Testimonial::create([
                        'name' => $r['name'], 'quote' => $r['quote'], 'source' => trim($r['place'].' · '.$r['date'], ' ·'),
                        'is_placeholder' => false, 'is_active' => false, 'sort' => ++$sort,
                    ]);
                }
            }
        }
    }

    public function faqs(): void
    {
        foreach (self::json('content.json')['faqs'] as $n => $f) {
            $faq = Faq::withTrashed()->firstOrNew(['question' => $f['question'], 'package_id' => null, 'tour_type_id' => null, 'destination_id' => null, 'travel_style_id' => null]);
            if (! $faq->exists || $this->refresh) {
                // the source writes some headings in lower case ("tours & itineraries")
                $faq->fill(['answer' => $f['answer'], 'group' => Str::title($f['group']), 'sort' => $n + 1, 'is_active' => true])->save();
            }
        }
    }

    // ---------------------------------------------------------------- landing pages

    public function landings(): int
    {
        $count = 0;
        foreach (File::files(database_path(self::DATA.'landings')) as $file) {
            $slug = $file->getFilenameWithoutExtension();
            $data = require $file->getPathname();
            $tour = in_array($slug, self::TOUR_PAGES, true) ? $slug : null;
            $sections = $this->resolve($data['sections']);
            $page = Page::firstOrNew(['key' => $tour ? "tour-$tour" : "landing-$slug"]);

            if ($page->exists && ! $this->refresh) {
                $page->data = ['sections' => self::fillEmpty($page->data['sections'] ?? [], $sections)] + ($page->data ?? []);
            } else {
                $page->fill([
                    'slug' => $tour ? null : $slug, 'template' => 'landing', 'title' => $data['title'],
                    'seo_title' => $data['seo_title'], 'meta_description' => $data['meta_description'],
                    'data' => ['sections' => $sections, 'source' => $data['source']], 'content' => null, 'noindex' => false,
                ]);
                $count++;
            }
            $page->save();
        }

        return $count;
    }
}
