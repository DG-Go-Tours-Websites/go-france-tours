{{-- Footer of gofrancetours.com: centred logo, contact details, Quick Links, Pages, olive bar. --}}
@php
    $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? '');
    $logo = asset('images/france/logo.webp').'?v='.@filemtime(public_path('images/france/logo.webp'));
@endphp
<footer class="bg-white text-brand-link {{ trim(View::yieldContent('flush_footer')) ? '' : 'mt-16' }}">
    <div class="container-x py-12 lg:py-16">
        <img src="{{ $logo }}" alt="{{ $site['brand_name'] }}" width="200" height="95" class="mx-auto h-24 w-auto" loading="lazy">
        <div class="mx-auto mt-10 grid max-w-5xl grid-cols-2 gap-8 text-sm md:grid-cols-[1.4fr_1fr_1fr]">
            <ul class="col-span-2 space-y-5 md:col-span-1">
                @if($tel)<li class="flex gap-3"><x-icon name="phone" class="mt-0.5 size-5 shrink-0"/><span><span class="ty-foot-label block text-base font-bold">Call Now</span><a class="ty-foot-phone hover:text-brand-red" href="tel:{{ $tel }}">{{ $site['phone_display'] ?: $site['phone'] }}</a></span></li>@endif
                @if(!empty($site['email']))<li class="flex gap-3"><x-icon name="mail" class="mt-0.5 size-5 shrink-0"/><span><span class="ty-foot-label block text-base font-bold">Email</span><a class="ty-foot-email break-all hover:text-brand-red" href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></span></li>@endif
                @if(!empty($site['address']))<li class="flex gap-3"><x-icon name="pin" class="mt-0.5 size-5 shrink-0"/><span><span class="ty-foot-label block text-base font-bold">Address</span><span class="ty-foot-address block max-w-xs">{{ $site['address'] }}</span></span></li>@endif
            </ul>
            <nav aria-label="Quick links">
                <p class="ty-foot-heading text-base font-bold">Quick Links:</p>
                <ul class="ty-foot-links mt-3 space-y-2">
                    @foreach(\App\Models\TourType::active()->get(['name', 'slug']) as $t)
                        <li><a class="hover:text-brand-red" href="{{ route('tours.show', $t->slug) }}">{{ $t->name }}</a></li>
                    @endforeach
                    <li><a class="hover:text-brand-red" href="{{ route('contact') }}">Contact Us</a></li>
                </ul>
            </nav>
            <nav aria-label="Pages">
                <p class="ty-foot-heading text-base font-bold">Pages:</p>
                <ul class="ty-foot-links mt-3 space-y-2">
                    @foreach([['About Us', route('about')], ['Blog', route('blog.index')], ['Contact Us', route('contact')], ['Terms and Conditions', route('terms')], ['Privacy Policy', route('privacy')], ['FAQS', route('faqs')]] as [$t, $u])
                        <li><a class="hover:text-brand-red" href="{{ $u }}">{{ $t }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
        @if(!empty($site['facebook_url']) || !empty($site['instagram_url']))
            <ul class="mt-8 flex justify-center gap-4">
                @if(!empty($site['facebook_url']))<li><a href="{{ $site['facebook_url'] }}" target="_blank" rel="noopener">Facebook</a></li>@endif
                @if(!empty($site['instagram_url']))<li><a href="{{ $site['instagram_url'] }}" target="_blank" rel="noopener">Instagram</a></li>@endif
            </ul>
        @endif
    </div>
    <div class="bg-brand-olive text-ink">
        <p class="ty-foot-copy container-x py-3 text-center text-sm font-semibold sm:text-left">&copy;{{ date('Y') }} GO France Tours. All rights reserved</p>
    </div>
</footer>
