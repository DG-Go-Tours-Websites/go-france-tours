{{-- Moving strip of package names. --}}
@php $names = \App\Models\Package::published()->orderBy('title')->get(['title', 'slug']); @endphp
@if($names->isNotEmpty())
    <div class="marquee bg-brand-blue py-3 text-white" style="--marquee-duration: {{ $names->count() * 6 }}s">
        <div class="marquee-track font-tight text-lg font-light">
            @foreach([false, true] as $copy)
                <ul class="flex" @if($copy) aria-hidden="true" @endif>
                    @foreach($names as $p)
                        <li class="flex items-center whitespace-nowrap"><a href="{{ route('packages.show', $p->slug) }}" class="ty-ticker px-5 hover:underline" @if($copy) tabindex="-1" @endif>{{ $p->title }}</a><span aria-hidden="true">&bull;</span></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
@endif
