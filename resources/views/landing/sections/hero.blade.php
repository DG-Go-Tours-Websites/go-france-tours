@include('partials.fr.survey-hero', ['title' => $s['lines'][0], 'accent' => $s['lines'][1] ?? null, 'photo' => $s['image'] ?? null,
    'badge' => ltrim($s['rating'] ?? '', '★ ') ?: null])
