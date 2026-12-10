<?php
/*
 * Required by extract.php. Turns the six tour-style landing pages (same layout on the source) into
 * database/seeders/data/source/landings/{slug}.php: the typed sections landing/sections/*.blade.php render.
 */

function extractLandings(string $dir): void
{
    foreach (['private-tours', 'honeymoon-tours', 'escorted-tours', 'small-group-tours', 'luxury-tours', 'group-tours'] as $slug) {
        $html = fetch(SITE."/$slug/", "page-$slug.html");
        $x = dom($html);
        foreach (iterator_to_array($x->query('//script|//noscript|//svg')) as $n) {
            $n->parentNode?->removeChild($n);
        }

        // element id -> background photo, from the page's own CSS
        preg_match_all('~elementor-element-([a-f0-9]+)[^{}]*\{[^{}]*?background-image:\s*url\(["\']?([^"\')]+)~', $html, $m, PREG_SET_ORDER);
        $css = [];
        foreach ($m as [, $id, $url]) {
            $r = ref($url);
            $r && ! str_contains($url, 'star-icon') && $css[$id] = $r;
        }
        $photos = function (DOMNode $section) use ($x, $css) {
            $found = [];
            foreach ($x->query('descendant-or-self::*[@data-id]', $section) as $el) {
                isset($css[$el->getAttribute('data-id')]) && $found[] = $css[$el->getAttribute('data-id')];
            }
            foreach ($x->query('.//img', $section) as $img) {
                $r = ref($img->getAttribute('data-src') ?: $img->getAttribute('src'));
                $r && ! preg_match('/logo|star-icon|google|mapmarker|\.svg/i', $r) && $found[] = $r;
            }

            return array_values(array_unique($found));
        };

        $sections = [];
        $packages = [];
        $packagesAt = null;
        foreach ($x->query('//*['.cls('e-parent').']') as $sec) {
            $widgets = [];
            foreach ($x->query('.//*[@data-widget_type]', $sec) as $w) {
                $type = strtok($w->getAttribute('data-widget_type'), '.');
                $widgets[] = ['type' => $type, 'node' => $w, 'text' => clean($w->textContent)];
            }
            $of = fn (string $type) => array_values(array_filter($widgets, fn ($w) => $w['type'] === $type));
            $textsOf = fn (string $type) => array_values(array_filter(array_column($of($type), 'text'), fn ($t) => $t !== ''));
            $items = fn (?array $w) => $w ? texts($x, './/li', $w['node']) : [];
            $all = clean($sec->textContent);
            $heads = $textsOf('heading');

            // package cards: only the links matter, the cards come from the packages themselves
            $links = [];
            foreach ($x->query('.//a[contains(@href,"/package/")]', $sec) as $a) {
                $links[] = basename(rtrim($a->getAttribute('href'), '/'));
            }
            if ($links && str_contains($all, 'People Booked')) {
                $packages = array_merge($packages, $links);
                // the heading sits in the same section as the cards on some pages
                if (($widgets[0]['type'] ?? '') === 'heading') {
                    $sections['packages_head'] = ['title' => $heads[0], 'text' => $textsOf('text-editor')[0] ?? ''];
                }

                continue;
            }

            if (! $heads || str_contains($all, '©')) {
                continue;
            }
            $first = $heads[0];
            $buttons = $textsOf('button');

            if (preg_match('/^(Best Value|Tailored\b)/i', $first) && ! isset($sections['hero'])) {
                $sections['hero'] = ['type' => 'hero', 'lines' => [$first], 'image' => $photos($sec)[0] ?? null,
                    'rating' => $textsOf('text-editor')[0] ?? ''];
            } elseif (str_contains($all, 'Doing it')) {
                $pairs = [];
                foreach ($x->query('.//*[@data-widget_type]', $sec) as $w) {
                    $pairs[] = clean($w->textContent);
                }
                $col = ['eyebrow' => '', 'title' => '', 'points' => [], 'button' => ''];
                $cols = [$col, $col];
                $side = 0;
                $parts = texts($x, './/*[self::span or self::p or self::h3][not(.//span)]', $sec);
                $start = array_search('A Trusted Choice', array_map(fn ($t) => substr($t, 0, 16), $parts), true);
                $parts = array_slice($parts, $start === false ? 0 : $start);
                $point = null;
                foreach ($parts as $t) {
                    if (str_starts_with($t, 'A Trusted Choice')) {
                        $cols[0]['eyebrow'] = $t;
                    } elseif (str_starts_with($t, 'The DIY')) {
                        $side = 1;
                        $cols[1]['eyebrow'] = $t;
                    } elseif (preg_match('/^(With |Doing it)/', $t)) {
                        $cols[$side]['title'] = $t;
                    } elseif ($t === 'Yourself') {
                        $cols[1]['title'] = 'Doing it Yourself';
                    } elseif (preg_match('/^(Plan|Build|Design|Request|Book|Start)\b.{0,40}$/', $t)) {
                        $cols[$side]['button'] = $t;
                    } elseif (str_ends_with($t, '.') || str_ends_with($t, '!')) {
                        $point !== null && $cols[$side]['points'][] = ['title' => $point, 'text' => $t];
                        $point = null;
                    } else {
                        $point = $t;
                    }
                }
                $sections['compare'] = ['type' => 'compare', 'title' => implode(' ', array_slice(array_values(array_filter($heads, fn ($h) => strlen($h) <= 90 && ! preg_match('/^(With |Doing it)/', $h))), 0, 2)),
                    'text' => collectLongest(array_values(array_filter($textsOf('heading'), fn ($h) => strlen($h) > 100))), 'columns' => $cols];
            } elseif (preg_match('/Saying About/i', $first)) {
                $reviews = [];
                $quotes = texts($x, './/span[starts-with(normalize-space(),"“")]|.//p[starts-with(normalize-space(),"“")][not(.//span)]', $sec);
                $names = texts($x, './/h6', $sec);
                $spans = texts($x, './/span|.//p', $sec);
                $avatars = array_values(array_filter($photos($sec)));
                foreach (array_values(array_unique($names)) as $i => $name) {
                    $quote = array_values(array_unique($quotes))[$i] ?? '';
                    $at = array_search($quote, $spans, true);
                    $after = $at === false ? [] : array_values(array_filter(array_slice($spans, $at + 1, 4), fn ($s) => $s !== $name && ! str_starts_with($s, '“')));
                    $quote !== '' && $reviews[] = ['name' => $name, 'quote' => trim($quote, '“”'), 'place' => $after[0] ?? '', 'date' => $after[1] ?? '', 'photo' => $avatars[$i] ?? null];
                }
                $sections['reviews'] = ['type' => 'reviews', 'title' => $first, 'rating' => $heads[1] ?? '', 'source_reviews' => $reviews];
            } elseif (str_starts_with($first, 'Frequently Asked')) {
                $faqs = [];
                $q = texts($x, './/summary|.//*[contains(@class,"title-text") or contains(@class,"accordion-title") or contains(@class,"toggle-title")]', $sec);
                foreach ($x->query('.//details|.//*['.cls('elementor-accordion-item').' or '.cls('elementor-toggle-item').' or '.cls('elementskit-card').']', $sec) as $item) {
                    $title = $x->query('.//summary|.//*['.cls('elementor-accordion-title').' or '.cls('elementor-toggle-title').' or '.cls('ekit-accordion-title').']', $item)->item(0);
                    if ($title) {
                        $question = clean($title->textContent);
                        $faqs[$question] = ['q' => $question, 'a' => trim(str_replace($question, '', clean($item->textContent)))];
                    }
                }
                $sections['faq'] = ['type' => 'faq', 'title' => $first, 'text' => $textsOf('text-editor')[0] ?? '', 'items' => array_values($faqs)];
            } elseif (str_starts_with($first, 'Stress-Free Payments')) {
                continue;   // shared "online booking" band: partials/sections/booking
            } elseif ($of('nested-carousel') || str_contains($all, 'Ask US A Question')) {
                $cards = [];
                $images = [];
                foreach ($x->query('.//img', $sec) as $img) {
                    $r = ref($img->getAttribute('data-src') ?: $img->getAttribute('src'));
                    $r && ! preg_match('/star-icon|logo/i', $r) && $images[] = $r;
                }
                $images = array_values(array_unique(array_merge($photos($sec), $images)));
                foreach ($widgets as $i => $w) {
                    if ($w['type'] === 'heading' && preg_match('/^(\d+) reviews$/i', $w['text'], $m)) {
                        $rest = array_slice($widgets, $i + 1, 8);
                        $h = array_values(array_filter($rest, fn ($r) => $r['type'] === 'heading'));
                        $t = array_values(array_filter($rest, fn ($r) => $r['type'] === 'text-editor'));
                        $li = array_values(array_filter($rest, fn ($r) => $r['type'] === 'html' || $r['type'] === 'icon-list'));
                        $cards[] = ['reviews' => (int) $m[1], 'title' => $h[0]['text'] ?? '', 'subtitle' => $h[1]['text'] ?? '',
                            'text' => $t[0]['text'] ?? '', 'points' => $items($li[0] ?? null), 'image' => $images[count($cards)] ?? null];
                    }
                }
                $sections['journeys'] = ['type' => 'journeys', 'title' => $first, 'text' => $textsOf('text-editor')[0] ?? '', 'cards' => $cards];
            } elseif ($of('icon-list') && ! isset($sections['intro'])) {
                $sections['intro'] = ['type' => 'intro', 'title' => $first, 'text' => $textsOf('text-editor')[0] ?? '',
                    'bullets' => $items($of('icon-list')[0]), 'button' => $buttons[0] ?? '', 'image' => $photos($sec)[0] ?? null];
            } elseif ($x->query('.//strong', $sec)->length) {
                $points = [];
                foreach ($x->query('.//strong', $sec) as $strong) {
                    $line = clean($strong->parentNode->parentNode->textContent);
                    $head = clean($strong->textContent);
                    $points[] = ['title' => rtrim($head, ' —-'), 'text' => trim(str_replace($head, '', $line))];
                }
                $sections['split'] = ['type' => 'features', 'title' => $first, 'text' => $heads[1] ?? ($textsOf('text-editor')[0] ?? ''),
                    'points' => $points, 'button' => $buttons[0] ?? '', 'image' => $photos($sec)[0] ?? null];
            } elseif ($buttons) {
                // the footer popup ("Discover France Your Way") sits in this container
                $sections['banner'] = ['type' => 'custom', 'title' => 'Discover France Your Way', 'text' => 'Guided, Self-Drive, or Private!', 'button' => $buttons[0]];
            } else {
                $packagesAt = $first;
                $sections['packages_head'] = ['title' => $first, 'text' => $textsOf('text-editor')[0] ?? ''];
            }
        }

        $sections['packages'] = ['type' => 'packages'] + ($sections['packages_head'] ?? ['title' => '', 'text' => '']) + ['slugs' => array_values(array_unique($packages))];
        $ordered = [];
        foreach (['hero', 'intro', 'journeys', 'packages', 'banner', 'split', 'compare', 'reviews', 'faq'] as $k) {
            if (isset($sections[$k])) {
                $ordered[] = $sections[$k];
            } else {
                fwrite(STDERR, "$slug: no $k section found\n");
            }
        }
        $ordered[] = ['type' => 'booking'];

        $description = $sections['intro']['text'] ?? '';
        $title = ucwords(str_replace('-', ' ', $slug));
        $page = ['title' => $title, 'seo_title' => "$title in France", 'source' => SITE."/$slug/",
            'meta_description' => mb_strimwidth($description, 0, 155, '…'), 'sections' => $ordered];
        file_put_contents("$dir/$slug.php", "<?php\n\n// Copied from ".SITE."/$slug/ by scripts/source-import/extract.php\nreturn ".var_export($page, true).";\n");
        echo "  landing $slug\n";
    }
}
