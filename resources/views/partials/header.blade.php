@php
    // Header of gofrancetours.com: white logo and menu over the hero photo; a white bar with the colour logo once
    // scrolled (and on light pages). The six campaign pages show only the logo and "Get Quote Now!" ($minimalHeader).
    $types = \App\Models\TourType::active()->get();
    $trips = \App\Models\Package::published()->whereIn('tour_type_id', $types->pluck('id'))->get(['title', 'slug', 'tour_type_id'])->groupBy('tour_type_id');
    $menus = [];
    foreach ($types as $t) {
        $menus[$t->slug] = [$t->name, route('tours.show', $t->slug), ($trips[$t->id] ?? collect())->map(fn ($p) => [$p->title, route('packages.show', $p->slug)])->all(), config("gofrance.menus.{$t->slug}")];
    }
    $about = [
        ['Why Us', url('/why-us'), 'menu-why-us', 'Choosing the right travel company makes all the difference between an ordinary trip and a lifetime experience.'],
        ['Meet Our Team', route('team'), 'menu-team', 'Behind every unforgettable journey is a passionate team. Get to know the travel experts who turn your trip into a once-in-a-lifetime experience.'],
        ['Testimonials', route('testimonials'), 'menu-testimonials', 'Hear from travelers whose ordinary trips became extraordinary experiences — all thanks to choosing the right travel company.'],
        ['Blogs', route('blog.index'), 'menu-blog', 'From insider tips to inspiring stories, our blog is your gateway to unforgettable travel. Discover how the right planning makes all the difference.'],
    ];
    $logo = \App\Models\Media::forPath($site['logo'] ?? null);
    $asset = fn (string $f) => asset("images/france/{$f}").'?v='.@filemtime(public_path("images/france/{$f}"));
    $logoDark = $logo ? $logo->url(min(480, max($logo->widths))) : $asset('logo.webp');
    $logoLight = $logo ? $logoDark : $asset('logo-white.webp');
    $solid = \Illuminate\Support\Facades\View::hasSection('solid_header');
    $minimal = $minimalHeader ?? false;
    $aboutPage = in_array(request()->path(), ['why-us', 'meet-our-team'], true);   // "About Us" picked out on these
    $cream = $aboutPage || request()->is('packages/*');   // the source's cream bar
    $phoneCream = \Illuminate\Support\Facades\View::hasSection('phone_cream_header');   // Coach Tours: the cream bar from the top on phones
    $phone = $site['phone'] ?? '';
    $phoneDisplay = $site['phone_display'] ?: $phone;
    $tel = preg_replace('/[^0-9+]/', '', $phone);
@endphp
<header class="{{ $solid ? 'sticky' : 'fixed inset-x-0' }} top-0 z-40 transition-colors duration-300 {{ $phoneCream ? 'max-sm:!bg-brand-cream max-sm:!text-brand-blue' : '' }}"
        x-data="{ mobile: false, menu: null, timer: null, scrolled: {{ $solid ? 'true' : 'false' }},
                  hover(name) { if (window.matchMedia('(hover: hover)').matches) { clearTimeout(this.timer); this.menu = name } },
                  leave() { if (window.matchMedia('(hover: hover)').matches) this.timer = setTimeout(() => this.menu = null, 200) },
                  toggle(name) { clearTimeout(this.timer); this.menu = this.menu === name ? null : name } }"
        @keydown.escape="mobile = false; menu = null" @click.outside="menu = null"
        @if(! $solid) x-init="scrolled = window.scrollY > 24" @scroll.window.passive="scrolled = window.scrollY > 24" @endif
        :class="scrolled || mobile || menu ? '{{ $cream ? 'bg-brand-cream text-brand-blue' : 'bg-white text-ink shadow-md' }}' : 'bg-transparent text-white'">
    <div class="container-x flex items-center justify-between gap-4 transition-[padding] duration-300 {{ $phoneCream ? 'max-sm:!py-[9px]' : '' }}" :class="scrolled || mobile ? '{{ $cream ? 'py-[9px] lg:py-4' : 'py-2' }}' : 'py-[5px] lg:py-3.5'">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $site['brand_name'] }}">
            <img x-show="!(scrolled || mobile || menu)" @if($solid) x-cloak @endif src="{{ $logoLight }}" alt="{{ $site['brand_name'] }}" width="200" height="93" class="h-[3.75rem] w-auto lg:h-[4.5rem] {{ $phoneCream ? 'max-sm:!hidden' : '' }}">
            <img x-show="scrolled || mobile || menu" @if(! $solid) x-cloak @endif src="{{ $logoDark }}" alt="{{ $site['brand_name'] }}" width="200" height="95" class="{{ $cream ? 'h-[3.875rem]' : 'h-14' }} w-auto {{ $phoneCream ? 'max-sm:!block max-sm:!h-[3.875rem]' : '' }}" :class="scrolled || mobile || 'lg:h-[4.5rem]'">
        </a>

        @if($minimal)
            <button type="button" class="btn btn-primary btn-header" @click="$store.modal.show()">Get Quote Now!</button>
        @else
            <nav class="hidden lg:flex items-center whitespace-nowrap text-[0.85rem] font-medium uppercase xl:text-base" aria-label="Main">
                <a href="{{ route('home') }}" class="px-2 py-2 xl:px-3" :class="menu ? '' : 'hover:text-brand-gold {{ request()->routeIs('home') ? 'text-brand-gold' : '' }}'" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
                @foreach($menus as $key => [$label, $href, $links, $card])
                    <div @mouseenter="hover('{{ $key }}')" @mouseleave="leave()" @focusout="$el.contains($event.relatedTarget) || (menu === '{{ $key }}' && (menu = null))">
                        <span class="inline-flex items-center">
                            <a href="{{ $href }}" class="py-2 pl-2 pr-0.5 xl:pl-3" :class="menu ? '' : 'hover:text-brand-gold'">{{ $label }}</a>
                            <button type="button" class="py-2 pr-2 focus-visible:!opacity-100 xl:pr-3" :class="menu && (menu === '{{ $key }}' ? 'text-brand-gold' : 'opacity-0')" :aria-expanded="menu === '{{ $key }}'" aria-controls="menu-{{ $key }}" aria-label="Show the {{ $label }} menu"
                                    @click="toggle('{{ $key }}')"><svg class="h-1.5 w-3" viewBox="0 0 12 6" fill="currentColor" aria-hidden="true"><path d="M0 0h12L6 6z"/></svg></button>
                        </span>
                        <div id="menu-{{ $key }}" x-show="menu === '{{ $key }}'" x-cloak x-transition.opacity class="mega-panel">
                            <div class="mega-wrap flex items-start gap-5">
                                @if($card)
                                    <a href="{{ $href }}" class="block w-[30%] shrink-0 p-5">
                                        <x-design-picture :name="$card['image']" class="h-[12.5rem] w-full object-cover"/>
                                        <span class="mt-5 block text-lg font-semibold uppercase leading-6 text-brand-blue">{{ $card['title'] }}</span>
                                        <span class="mb-2.5 mt-5 block text-sm font-normal leading-[1.3] text-ink-soft">{{ $card['text'] }}</span>
                                    </a>
                                @endif
                                <div class="min-w-0 flex-1 px-5 pb-5 pt-[1.875rem]">
                                    <p class="text-[1.625rem] font-bold leading-none text-brand-red">{{ $card['heading'] ?? $label }}</p>
                                    <ul class="mt-10 grid grid-cols-2 gap-y-[1.875rem]">
                                        @foreach($links as [$t, $u])
                                            <li><a href="{{ $u }}" class="flex items-start gap-1.5 text-[0.9375rem] font-normal leading-5 text-ink-soft hover:text-brand-red"><span class="w-5 shrink-0 text-xl leading-5 text-brand-red" aria-hidden="true">&#x269C;&#xFE0E;</span>{{ $t }}</a></li>
                                        @endforeach
                                    </ul>
                                    <a href="{{ $href }}" class="ml-auto mr-2.5 mt-[1.875rem] flex w-fit items-center gap-2.5 px-6 py-3 text-[0.9375rem] font-medium leading-4 text-brand-red hover:underline">View More Packages <span aria-hidden="true">&rarr;</span></a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                <a href="{{ route('faqs') }}" class="px-2 py-2 xl:px-3" :class="menu ? '' : 'hover:text-brand-gold'">FAQs</a>
                <div @mouseenter="hover('about')" @mouseleave="leave()" @focusout="$el.contains($event.relatedTarget) || (menu === 'about' && (menu = null))">
                    <span class="inline-flex items-center">
                        <a href="{{ route('about') }}" class="py-2 pl-2 pr-0.5 xl:pl-3 {{ $aboutPage ? 'text-brand-peach' : '' }}" :class="menu ? '' : 'hover:text-brand-gold'">About Us</a>
                        <button type="button" class="py-2 pr-2 focus-visible:!opacity-100 xl:pr-3" :class="menu && (menu === 'about' ? 'text-brand-gold' : 'opacity-0')" :aria-expanded="menu === 'about'" aria-controls="menu-about" aria-label="Show the About Us menu"
                                @click="toggle('about')"><svg class="h-1.5 w-3" viewBox="0 0 12 6" fill="currentColor" aria-hidden="true"><path d="M0 0h12L6 6z"/></svg></button>
                    </span>
                    <div id="menu-about" x-show="menu === 'about'" x-cloak x-transition.opacity class="mega-panel">
                        <ul class="mega-wrap grid grid-cols-4">
                            @foreach($about as [$t, $u, $image, $text])
                                <li class="p-5">
                                    <a href="{{ $u }}" class="block">
                                        <x-design-picture :name="$image" class="h-[9.375rem] w-full object-cover"/>
                                        <span class="mt-5 block text-lg font-semibold uppercase leading-6 text-brand-red">{{ $t }}</span>
                                        <span class="mb-2.5 mt-5 block text-[0.9375rem] font-light leading-[1.3] text-ink-soft">{{ $text }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <a href="{{ route('contact') }}" class="px-2 py-2 xl:px-3" :class="menu ? '' : 'hover:text-brand-gold'" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact Us</a>
            </nav>

            <button type="button" class="lg:hidden grid size-8 shrink-0 place-items-center border border-current" :aria-expanded="mobile" aria-controls="mobile-menu" :aria-label="mobile ? 'Close menu' : 'Menu'" aria-label="Menu" @click="mobile = !mobile">
                <x-icon name="menu" class="size-6" x-show="!mobile"/>
                <x-icon name="x" class="size-5" x-show="mobile" x-cloak/>
            </button>
        @endif
    </div>

    @unless($minimal)
    <nav id="mobile-menu" class="lg:hidden bg-white text-ink" x-show="mobile" x-cloak aria-label="Mobile" x-data="{ sec: null }" x-effect="document.documentElement.classList.toggle('overflow-hidden', mobile)">
        <div class="flex h-[calc(100svh-5rem)] flex-col overflow-y-auto overscroll-contain">
            <div class="container-x py-1">
                <a class="block border-b border-gray-200 py-3.5 font-bold" href="{{ route('home') }}">Home</a>
                @foreach($menus as $key => [$label, $href, $links, $all])
                    <div class="border-b border-gray-200">
                        <button type="button" class="flex w-full items-center justify-between py-3.5 font-bold" :aria-expanded="sec === '{{ $key }}'" aria-controls="m-{{ $key }}" @click="sec = sec === '{{ $key }}' ? null : '{{ $key }}'">
                            {{ $label }} <x-icon name="chevron-down" class="size-5"/>
                        </button>
                        <ul id="m-{{ $key }}" x-show="sec === '{{ $key }}'" x-cloak class="pb-3 text-sm">
                            <li><a href="{{ $href }}" class="block py-2 pl-3 font-bold text-brand-red" @click="mobile = false">View More Packages</a></li>
                            @foreach($links as [$t, $u])<li><a href="{{ $u }}" class="block py-2 pl-3" @click="mobile = false">{{ $t }}</a></li>@endforeach
                        </ul>
                    </div>
                @endforeach
                <a class="block border-b border-gray-200 py-3.5 font-bold" href="{{ route('faqs') }}">FAQs</a>
                <a class="block border-b border-gray-200 py-3.5 font-bold" href="{{ route('about') }}">About Us</a>
                @foreach($about as [$t, $u])<a class="block border-b border-gray-100 py-3 pl-3 text-sm" href="{{ $u }}">{{ $t }}</a>@endforeach
                <a class="block border-b border-gray-200 py-3.5 font-bold" href="{{ route('contact') }}">Contact Us</a>
            </div>
            <div class="mt-auto grid grid-cols-2 gap-2 bg-brand-cream p-4">
                <button type="button" class="btn btn-primary btn-sm" @click="mobile = false; $store.modal.show()">Get Free Quote</button>
                @if($tel)<a class="btn btn-outline btn-sm" href="tel:{{ $tel }}">Call Us</a>@endif
            </div>
        </div>
    </nav>
    @endunless
</header>
