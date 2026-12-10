{{-- A fixed design photo from public/images/france (with its "-800" copy for phones when there is one). --}}
@props(['name', 'alt' => '', 'sizes' => '100vw', 'priority' => false])
@php
    $file = public_path("images/france/{$name}.webp");
    $size = is_file($file) ? getimagesize($file) : [1200, 800];
    $small = is_file(public_path("images/france/{$name}-800.webp"));
@endphp
<img src="{{ asset("images/france/{$name}.webp") }}" @if($small) srcset="{{ asset("images/france/{$name}-800.webp") }} 800w, {{ asset("images/france/{$name}.webp") }} {{ $size[0] }}w" sizes="{{ $sizes }}" @endif
     width="{{ $size[0] }}" height="{{ $size[1] }}" alt="{{ $alt }}" decoding="async" @if($priority) fetchpriority="high" @else loading="lazy" @endif {{ $attributes }}>
