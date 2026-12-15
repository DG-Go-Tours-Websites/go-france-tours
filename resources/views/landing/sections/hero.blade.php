@php $info = $page->slug === 'why-us'; @endphp
@include('partials.fr.survey-hero', ['campaign' => ! empty($minimalHeader) ? $page->title : null, 'title' => $s['lines'][0], 'accent' => $info ? null : ($s['lines'][1] ?? null),
    'lead' => $info ? ($s['lines'][1] ?? null) : null, 'pill' => $info, 'banner' => $info, 'photo' => $s['image'] ?? null,
    'badge' => ltrim($s['rating'] ?? '', '★ ') ?: null, 'phoneCoach' => $phoneCoach ?? false])
