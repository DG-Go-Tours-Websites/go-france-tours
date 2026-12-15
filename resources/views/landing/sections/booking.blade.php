{{-- The three tour type pages: phones get the looping booking card slider, as on the home page. --}}
@include('partials.fr.booking', ['peek' => in_array($page->key, ['tour-self-drive', 'tour-chauffeur-driven', 'tour-coach-tours'], true) || $page->slug === 'why-us'])
