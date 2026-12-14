{{-- Footer of gofrancetours.com, measured on the source: centred logo; contact details, Quick Links and Pages
     (stacked and centred on phones); olive bar; and a bar that slides up once the page is scrolled. --}}
@php
    $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? '');
    $number = ($site['phone_display'] ?? '') ?: ($site['phone'] ?? '');
    $logo = asset('images/france/logo.webp').'?v='.@filemtime(public_path('images/france/logo.webp'));
    $tours = \App\Models\TourType::active()->pluck('slug')->all();
    $quick = [];
    foreach (['self-drive' => 'Self Drive', 'coach-tours' => 'Coach Tours', 'chauffeur-driven' => 'Chauffeur Driven'] as $slug => $name) {
        if (in_array($slug, $tours, true)) {
            $quick[] = [$name, route('tours.show', $slug)];
        }
    }
    $quick[] = ['Contact Us', route('contact')];
    $legal = [['Terms and Conditions', route('terms')], ['Privacy Policy', route('privacy')]];
    $pages = [['About Us', route('about')], ['Blog', route('blog.index')], ['Contact Us', route('contact')], ...$legal, ['FAQS', route('faqs')]];
    $label = 'ty-foot-label flex items-center justify-center gap-[5px] md:justify-start';
    $value = 'mt-[5px] text-foot-ink md:pl-[30px]';
    $rule = 'mx-auto my-[5px] block w-[115px] border-t border-dotted border-foot-ink/50 md:hidden';
@endphp
<footer class="bg-white text-brand-blue {{ trim(View::yieldContent('flush_footer')) ? '' : 'mt-16' }}">
    <div class="px-2.5 pt-5 pb-2.5 md:px-[60px] md:py-[90px]">
        <div class="mx-auto max-w-[1290px]">
            <img src="{{ $logo }}" alt="{{ $site['brand_name'] }}" width="300" height="143" class="mx-auto h-auto w-[200px] md:w-[300px]" loading="lazy">
            <div class="mt-[15px] flex flex-wrap justify-start gap-y-2.5 text-center md:mt-[45px] md:gap-5 md:text-left">
                <div class="grid w-full grid-cols-[2fr_3fr] content-start gap-y-2.5 md:grid-cols-1 md:p-2.5 lg:w-[39%]">
                    @if($tel)
                        <div class="md:py-2.5">
                            <p class="{{ $label }}"><x-foot-icon name="phone" class="size-[18px] md:size-5"/>Call Now</p>
                            <p class="ty-foot-phone {{ $value }}"><a class="hover:text-brand-red" href="tel:{{ $tel }}">{{ $number }}</a></p>
                        </div>
                    @endif
                    @if(!empty($site['email']))
                        <div class="min-w-0 md:py-2.5">
                            <p class="{{ $label }}"><x-foot-icon name="mail" class="size-[18px] md:size-5"/>Email</p>
                            <p class="ty-foot-email {{ $value }} break-words"><a class="hover:text-brand-red" href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></p>
                        </div>
                    @endif
                    @if(!empty($site['address']))
                        <div class="col-span-2 md:col-span-1 md:py-2.5">
                            <span class="{{ $rule }}" aria-hidden="true"></span>
                            <p class="{{ $label }}"><x-foot-icon name="pin" class="size-[18px] md:size-5"/>Address</p>
                            {{-- The source breaks the address after its first part. --}}
                            <p class="ty-foot-address {{ $value }}">{!! nl2br(e(\Illuminate\Support\Str::replaceFirst(', ', ",\n", $site['address'])), false) !!}</p>
                        </div>
                    @endif
                </div>
                <nav aria-label="Quick links" class="w-full md:w-[48%] md:p-2.5 lg:w-[30%]">
                    <span class="{{ $rule }}" aria-hidden="true"></span>
                    <p class="ty-foot-heading">Quick Links</p>
                    <ul class="ty-foot-links mt-5 space-y-2 md:mt-[30px] md:space-y-2.5">
                        @foreach($quick as [$t, $u])
                            <li><a class="hover:text-brand-red" href="{{ $u }}">{{ $t }}</a></li>
                        @endforeach
                        {{-- The source has no Pages list on phones; the legal pages stay reachable there. --}}
                        @foreach($legal as [$t, $u])
                            <li class="md:hidden"><a class="hover:text-brand-red" href="{{ $u }}">{{ $t }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                <nav aria-label="Pages" class="hidden md:block md:w-[48%] md:p-2.5 lg:w-[20%]">
                    <p class="ty-foot-heading">Pages</p>
                    <ul class="ty-foot-links mt-[30px] space-y-2.5">
                        @foreach($pages as [$t, $u])
                            <li><a class="hover:text-brand-red" href="{{ $u }}">{{ $t }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            </div>
            @if(!empty($site['facebook_url']) || !empty($site['instagram_url']))
                <ul class="mt-5 flex justify-center gap-4">
                    @if(!empty($site['facebook_url']))<li><a class="hover:text-brand-red" href="{{ $site['facebook_url'] }}" target="_blank" rel="noopener">Facebook</a></li>@endif
                    @if(!empty($site['instagram_url']))<li><a class="hover:text-brand-red" href="{{ $site['instagram_url'] }}" target="_blank" rel="noopener">Instagram</a></li>@endif
                </ul>
            @endif
        </div>
    </div>
    <div class="bg-brand-olive py-2.5 text-white md:px-[60px]">
        <p class="ty-foot-copy mx-auto max-w-[1290px] px-2.5 py-2.5 text-center md:py-0 md:text-left">&copy;{{ date('Y') }} GO France Tours. All rights reserved</p>
    </div>
</footer>
{{-- Tablets and up (phones have partials/mobile-cta): sticks to the bottom of the window after 300px of scrolling,
     and rests under the footer at the end of the page. --}}
<div x-data="{ shown: false }" x-init="shown = window.scrollY > 300" @scroll.window.passive="shown = window.scrollY > 300"
     :class="shown && '!visible !translate-y-0 !opacity-100'"
     class="invisible sticky bottom-0 z-30 hidden translate-y-full bg-foot-bar text-brand-blue opacity-0 shadow-[0_-5px_5px_0_rgb(0_0_0/0.14)] transition-all duration-400 md:block">
    <div class="mx-auto flex max-w-[1290px] items-center p-2.5">
        <p class="ty-cta-line-b hidden w-[35%] px-2.5 lg:block">Consult with our Travel Specialists at</p>
        @if($tel)
            <p class="ty-foot-bar-phone px-2.5 lg:w-[35%]">
                <a href="tel:{{ $tel }}" class="inline-flex items-center gap-[5px] uppercase hover:underline"><x-foot-icon name="call" class="size-7"/>{{ $number }}</a>
            </p>
        @endif
        <div class="ml-auto px-2.5 lg:ml-0 lg:w-[20%]">
            <button type="button" class="btn btn-primary btn-quote gap-2.5" @click="$store.modal.show()">Request A Quote<x-foot-icon name="arrow" class="size-5"/></button>
        </div>
    </div>
</div>
