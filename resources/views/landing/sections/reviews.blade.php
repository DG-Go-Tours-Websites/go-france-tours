@include('partials.fr.reviews', ['title' => $s['title'], 'rating' => ltrim($s['rating'] ?? '', '★ '), 'testimonials' => $testimonials, 'variant' => $page->slug === 'why-us' ? 'plain' : 'dark',
    'backdrop' => $page->slug === 'why-us', 'full' => $page->slug === 'why-us', 'peek' => ($phoneCoach ?? false) || $page->slug === 'why-us'])
