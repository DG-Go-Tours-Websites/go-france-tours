<?php
/*
 * Builds database/seeders/data/source/{packages,posts,content}.json and landings/{slug}.php for the six
 * "tour style" landing pages from gofrancetours.com (the owner's own site).
 *
 *   php scripts/source-import/extract.php <html-cache-dir>
 *
 * Pages are downloaded into the cache dir once; delete it to re-read the live site. Nothing is invented here:
 * every value is read from the source. Tracking tags and third-party widgets are never read.
 */

const SITE = 'https://gofrancetours.com';

$cache = rtrim($argv[1] ?? sys_get_temp_dir().'/gft-source', '/\\');
$out = dirname(__DIR__, 2).'/database/seeders/data/source';
@mkdir($cache, 0755, true);
@mkdir("$out/landings", 0755, true);
libxml_use_internal_errors(true);

function fetch(string $url, string $name): string
{
    global $cache;
    $file = "$cache/$name";
    if (! is_file($file) || ! filesize($file)) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120, CURLOPT_USERAGENT => 'Mozilla/5.0 (content migration)']);
        $body = curl_exec($ch);
        if ($body === false || curl_getinfo($ch, CURLINFO_RESPONSE_CODE) >= 400) {
            fwrite(STDERR, "could not fetch $url: ".curl_error($ch)."\n");
            exit(1);
        }
        file_put_contents($file, $body);
    }

    return file_get_contents($file);
}

function api(string $type): array
{
    return json_decode(fetch(SITE."/wp-json/wp/v2/$type?per_page=100&_embed=wp:featuredmedia", "api-$type.json"), true);
}

function dom(string $html): DOMXPath
{
    $d = new DOMDocument();
    $d->loadHTML('<?xml encoding="utf-8"?>'.$html);

    return new DOMXPath($d);
}

/** Stands in for <br> on package pages: textContent would otherwise glue the two lines into one word. */
const BR = "\u{E000}";

function clean(?string $s): string
{
    return trim(preg_replace('/[\s\x{00a0}]+/u', ' ', html_entity_decode(str_replace(BR, ' ', (string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** Upload URL -> "src:YYYY/MM/file" (the importer downloads it once). */
function ref(?string $url): ?string
{
    return $url && preg_match('~wp-content/uploads/([^"\'?)\s]+)~', $url, $m) ? 'src:'.rawurldecode($m[1]) : null;
}

function cls(string $c): string
{
    return "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";
}

function texts(DOMXPath $x, string $query, ?DOMNode $ctx = null): array
{
    $found = [];
    foreach ($x->query($query, $ctx) as $n) {
        if (($t = clean($n->textContent)) !== '') {
            $found[] = $t;
        }
    }

    return $found;
}

/** The background photos of an element (url inside a CSS url() or a style attribute). */
function bg(DOMXPath $x, DOMNode $ctx): array
{
    $found = [];
    foreach ($x->query('.//*[contains(@style,"background-image")]', $ctx) as $n) {
        preg_match('~url\(["\']?([^"\')]+)~', $n->getAttribute('style'), $m) && $found[] = ref($m[1]);
    }

    return array_values(array_filter($found));
}

/* ------------------------------------------------------------------ package cards (price, badge, counters) */

$cards = [];
foreach (['self-drive', 'chauffeur-driven', 'coach-tours'] as $type) {
    $x = dom(fetch(SITE."/$type/", "page-$type.html"));
    foreach ($x->query('//*['.cls('e-loop-item').' and '.cls('type-package').']') as $card) {
        $link = $x->query('.//a[contains(@href,"/package/")]', $card)->item(0);
        if (! $link) {
            continue;
        }
        $slug = basename(rtrim($link->getAttribute('href'), '/'));
        $t = implode("\n", texts($x, './/text()', $card));
        preg_match('/(\d+)% off/i', $t, $off);
        preg_match('/(\d+) People Booked This Month/i', $t, $month);
        preg_match('/(\d+) Customer Reviews/i', $t, $reviews);
        preg_match('/From \$([\d,]+)\n\$([\d,]+)/', $t, $price);
        $cards[$slug] = [
            'discount' => isset($off[1]) ? (int) $off[1] : null,
            'booked_month' => isset($month[1]) ? (int) $month[1] : null,
            'review_count' => isset($reviews[1]) ? (int) $reviews[1] : null,
            'price_was' => isset($price[1]) ? (int) str_replace(',', '', $price[1]) : null,
            'price_from' => isset($price[2]) ? (int) str_replace(',', '', $price[2]) : null,
            'card_points' => texts($x, './/*['.cls('elementor-widget-text-editor').']//li', $card),
        ];
    }
}

// short descriptions shown on the /packages listing
$listing = [];
$x = dom(fetch(SITE.'/packages/', 'page-packages.html'));
foreach ($x->query('//*['.cls('e-loop-item').' and '.cls('type-package').']') as $card) {
    $link = $x->query('.//a[contains(@href,"/package/")]', $card)->item(0);
    $long = collectLongest(texts($x, './/p', $card));
    $link && $long !== '' && $listing[basename(rtrim($link->getAttribute('href'), '/'))] = $long;
}

function collectLongest(array $list): string
{
    usort($list, fn ($a, $b) => strlen($b) <=> strlen($a));

    return $list[0] ?? '';
}

/* ------------------------------------------------------------------ packages */

$types = array_column(api('tour-type'), 'slug', 'id');
$interests = array_column(api('interests'), null, 'id');
$packages = [];

foreach (api('package') as $p) {
    $slug = $p['slug'];
    $x = dom(preg_replace('~<br\b[^>]*>~i', BR, fetch(SITE."/package/$slug/", "pkg-$slug.html")));
    $card = $cards[$slug] ?? [];
    $all = implode("\n", texts($x, '//body//text()[not(ancestor::script) and not(ancestor::style)]'));
    preg_match('/Duration\n(\d+) Days? ?\/ ?(\d+) Nights?/i', $all, $dur);
    preg_match('/PEOPLE GOING\n(\d+\+?) Booked/i', $all, $going);

    $title = clean($p['title']['rendered']);
    $intro = '';
    foreach ($x->query('//h2[normalize-space()!=""]') as $h) {
        if (clean($h->textContent) === $title && ($next = $x->query('following::p[string-length(normalize-space())>40][1]', $h)->item(0))) {
            $intro = clean($next->textContent);
            break;
        }
    }

    $tab = fn (int $i) => $x->query("//*[@role='tabpanel' and @data-tab-index='$i']")->item(0);

    $itinerary = [];
    foreach ($x->query('.//li['.cls('dce-acf-repeater-item').']', $tab(1)) as $li) {
        $fields = $x->query('.//*[contains(@data-widget_type,"dyncontel-acf")]', $li);
        $body = $x->query('(.//*[contains(@data-widget_type,"dyncontel-acf")])[last()]', $li)->item(0);
        // paragraphs are separated by a blank line; a <br> inside one is a single new line
        $paras = [];
        foreach ($x->query('.//p|.//li', $body)->length ? $x->query('.//p|.//li', $body) : [$body] as $node) {
            $lines = array_filter(array_map('clean', explode(BR, (string) $node?->textContent)), 'strlen');
            $lines && $paras[] = implode("\n", $lines);
        }
        $head = $x->query('.//*['.cls('custom-font').']', $li)->item(0);
        $itinerary[] = ['title' => clean($head?->textContent), 'body' => implode("\n\n", $paras), 'images' => array_slice(bg($x, $li), 0, 2)];
    }

    $highlights = [];
    foreach ($x->query('.//li['.cls('acc_section').']', $tab(2)) as $li) {
        $highlights[] = [
            'title' => clean($x->query('.//*['.cls('accordion-title').']', $li)->item(0)?->textContent),
            'items' => texts($x, './/*['.cls('acc_content').']//li', $li) ?: texts($x, './/*['.cls('acc_content').']//p', $li),
            'images' => array_slice(bg($x, $li), 0, 2),
        ];
    }

    // the closing "Note: ... upgrades" lines sometimes sit inside the list: keep them apart
    $overnights = [];
    $note = [];
    foreach (texts($x, './/li', $tab(3)) as $line) {
        [$stay, $rest] = array_pad(preg_split('/(?=Note:|Upgraded options)/', $line, 2), 2, '');
        trim($stay) !== '' && $overnights[] = trim($stay);
        $rest !== '' && $note[] = trim($rest);
    }
    $overnightNote = clean(implode(' ', array_unique(array_merge($note, array_filter(texts($x, './/p[not(ancestor::li)]', $tab(3)))))));

    $includes = [];
    foreach ($x->query('.//h2|.//h3|.//h4|.//h5|.//h6|.//strong[not(ancestor::li) and not(ancestor::p)]|.//p[not(ancestor::li)]|.//li', $tab(4)) as $n) {
        $t = clean($n->textContent);
        if ($t === '' || $t === 'Package Includes' || end($includes) === $t) {
            continue;
        }
        $includes[] = $t;
    }

    $map = $x->query('.//img', $tab(5))->item(0);

    $media = $p['_embedded']['wp:featuredmedia'][0] ?? [];
    $packages[] = [
        'slug' => $slug,
        'title' => $title,
        'url' => $p['link'],
        'tour_type' => $types[$p['tour-type'][0] ?? 0] ?? null,
        'interests' => array_values(array_map(fn ($id) => $interests[$id]['slug'], array_filter($p['interests'] ?? [], fn ($id) => isset($interests[$id])))),
        'intro' => $intro,
        'summary' => $listing[$slug] ?? $intro,
        'days' => (int) ($dur[1] ?? count($itinerary)),
        'nights' => (int) ($dur[2] ?? max(1, count($itinerary) - 1)),
        'booked_total' => $going[1] ?? null,
        'cover' => ref($media['source_url'] ?? null),
        'itinerary' => $itinerary,
        'highlights' => $highlights,
        'overnights' => $overnights,
        'overnight_note' => $overnightNote,
        'includes' => $includes,
        'map' => ref($map?->getAttribute('data-src') ?: $map?->getAttribute('src')),
    ] + $card;
}

/* ------------------------------------------------------------------ blog posts */

$cats = array_column(api('categories'), 'name', 'id');
$posts = [];
foreach (api('posts') as $p) {
    $media = $p['_embedded']['wp:featuredmedia'][0] ?? [];
    $x = dom(fetch($p['link'], "post-{$p['slug']}.html"));
    $content = $x->query('//*[contains(@data-widget_type,"theme-post-content")]')->item(0);
    $body = '';
    if ($content) {
        foreach ($x->query('.//h2|.//h3|.//h4|.//p[not(ancestor::li)]|.//ul|.//ol', $content) as $n) {
            if (in_array($n->nodeName, ['ul', 'ol'], true)) {
                $items = array_map(fn ($t) => '<li>'.htmlspecialchars($t, ENT_NOQUOTES).'</li>', texts($x, './li', $n));
                $items && $body .= "<{$n->nodeName}>".implode('', $items)."</{$n->nodeName}>";
            } elseif (($t = clean($n->textContent)) !== '') {
                $tag = $n->nodeName === 'p' ? 'p' : ($n->nodeName === 'h4' ? 'h3' : $n->nodeName);
                $body .= "<$tag>".htmlspecialchars($t, ENT_NOQUOTES)."</$tag>";
            }
        }
    }
    $posts[] = [
        'slug' => $p['slug'], 'url' => $p['link'], 'title' => clean($p['title']['rendered']), 'date' => $p['date'],
        'category' => $cats[$p['categories'][0] ?? 0] ?? null,
        'body' => $body ?: ($p['content']['rendered'] ?? ''),
        'excerpt' => clean(strip_tags($p['excerpt']['rendered'] ?? '')),
        'image' => ref($media['source_url'] ?? null),
    ];
}

/* ------------------------------------------------------------------ team */

$x = dom(fetch(SITE.'/meet-our-team/', 'page-meet-our-team.html'));
$onPage = [];
foreach ($x->query('//a[contains(@href,"/team/")]') as $a) {
    $onPage[] = basename(rtrim($a->getAttribute('href'), '/'));
}
$onPage = array_values(array_unique($onPage));
$pageText = implode("\n", texts($x, '//body//text()[not(ancestor::script) and not(ancestor::style)]'));
$team = [];
foreach (api('team') as $t) {
    $name = clean($t['title']['rendered']);
    if (! str_contains($pageText, $name)) {
        continue;   // profiles in the sitemap but not on the team page are left out
    }
    $tx = dom(fetch($t['link'], "team-{$t['slug']}.html"));
    $paras = [];
    foreach ($tx->query('//*[@data-elementor-type="single-post" or @data-elementor-type="single"]//p[string-length(normalize-space())>60]') as $p) {
        $s = clean($p->textContent);
        ! str_contains($s, 'form submission') && $paras[] = $s;
    }
    // the card text on the team page starts with "Hi/Hey/I'm ..." right after the name
    $card = preg_match('/\n'.preg_quote($name, '/').'\n(.*?)\nFacebook\n/s', "\n".$pageText, $m) ? clean($m[1]) : '';
    $team[] = [
        'name' => $name, 'slug' => $t['slug'], 'url' => $t['link'], 'card' => $card, 'paragraphs' => array_values(array_unique($paras)),
        'photo' => ref($t['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null),
        'order' => (int) strpos($pageText, "\n$name\n"),
    ];
}
usort($team, fn ($a, $b) => $a['order'] <=> $b['order']);

/* ------------------------------------------------------------------ FAQs, legal pages */

$x = dom(fetch(SITE.'/frequently-asked-questions/', 'page-faqs.html'));
$faqs = [];
$group = '';
foreach ($x->query('//*['.cls('accordion-title').' or '.cls('elementor-heading-title').' or '.cls('ekit-accordion-title').' or '.cls('e-n-accordion-item-title-text').' or '.cls('elementor-toggle-title').' or '.cls('elementor-accordion-title').']') as $n) {
    $t = clean($n->textContent);
    if (preg_match('/^\d+\.\s*(.+)$/', $t, $m)) {
        $item = $x->query('ancestor::details[1]|ancestor::div[contains(@class,"accordion-item") or contains(@class,"elementskit-card")][1]', $n)->item(0);
        $item ??= $n->parentNode->parentNode;
        $answer = trim(str_replace($t, '', clean($item->textContent)));
        $faqs[] = ['question' => $m[1], 'answer' => $answer, 'group' => $group];
    } elseif (in_array(mb_strtolower($t), ['general information', 'booking & payments', 'tours & itineraries', 'travel requirements', 'on tour'], true)) {
        $group = $t;
    }
}

$legal = [];
foreach (['terms' => 'terms-and-conditions', 'privacy' => 'privacy-policy'] as $key => $slug) {
    $x = dom(fetch(SITE."/$slug/", "page-$slug.html"));
    $html = '';
    $seen = [];
    foreach ($x->query('//*[@data-elementor-type="wp-page"]//*[self::h2 or self::h3 or self::h4 or self::p or self::ul or self::ol][not(ancestor::li) and not(ancestor::form)]') as $n) {
        $t = clean($n->textContent);
        if ($t === '' || str_contains($t, 'form submission') || $t === 'Powered by GSheetConnector') {
            continue;
        }
        if (preg_match('/What Travelers Are Saying|Stress-Free Payments|Our Partners|Our Articles/i', $t)) {
            break;   // the shared bands below the legal text
        }
        // the live legal pages still name the sister brand they were copied from (owner approved the correction)
        $t = str_replace(['Go New Zealand Tours', 'GoNewZealandTours', 'New Zealand', 'gonewzealandtours.com', 'goirishtours.com'],
            ['Go France Tours', 'Go France Tours', 'France', 'gofrancetours.com', 'gofrancetours.com'], $t);
        if (in_array($n->nodeName, ['ul', 'ol'], true)) {
            $items = array_map(fn ($i) => '<li>'.htmlspecialchars(str_replace(['New Zealand', 'gonewzealandtours.com'], ['France', 'gofrancetours.com'], $i), ENT_NOQUOTES).'</li>', texts($x, './li', $n));
            $html .= "<{$n->nodeName}>".implode('', $items)."</{$n->nodeName}>";
        } elseif (! isset($seen[$t])) {
            $tag = $n->nodeName === 'p' ? 'p' : ($n->nodeName === 'h4' ? 'h3' : $n->nodeName);
            if ($tag !== 'h2' || ! preg_match('/^(Terms And Conditions|Privacy Policy)$/i', $t)) {
                $html .= "<$tag>".htmlspecialchars($t, ENT_NOQUOTES)."</$tag>";
            }
            $seen[$t] = true;
        }
    }
    $legal[$key] = $html;
}

$flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;
file_put_contents("$out/packages.json", json_encode($packages, $flags));
file_put_contents("$out/posts.json", json_encode($posts, $flags));
file_put_contents("$out/content.json", json_encode(['team' => $team, 'faqs' => $faqs, 'legal' => $legal], $flags));

/* ------------------------------------------------------------------ the six tour-style landing pages */

require __DIR__.'/landings.php';
extractLandings("$out/landings");

echo count($packages).' packages, '.count($posts).' posts, '.count($team).' team, '.count($faqs)." FAQs\n";
