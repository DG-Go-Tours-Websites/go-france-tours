@include('partials.fr.reviews', ['title' => $s['title'], 'rating' => ltrim($s['rating'] ?? '', '★ '), 'testimonials' => $testimonials])
