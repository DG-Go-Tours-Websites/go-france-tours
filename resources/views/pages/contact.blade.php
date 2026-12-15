@extends('layouts.app')
@section('flush_footer', '1')
@section('phone_cream_header', '1')

@section('content')
@include('partials.fr.survey-hero', ['noSurvey' => true, 'title' => $page->title, 'lead' => trim(strip_tags($content)), 'design' => 'hero-contact', 'phoneCoach' => true, 'phonePad' => true, 'phoneLead' => 'Have questions or need help planning your trip? Our team is here to assist you every step of the way.'])

<section aria-labelledby="help-title">
    {{-- 1290px with two equal columns, like the source (not the site's 1390px) --}}
    <div class="container-x !max-w-[calc(1290px+3rem)] grid gap-10 py-[75px] max-sm:gap-[30px] lg:grid-cols-2 lg:gap-x-5 lg:py-20">
        <div class="max-sm:order-last">
            <h2 id="help-title" class="ty-help-title text-brand-blue">We’re Here to Help You Explore France</h2>
            <p class="ty-help-lead mt-4 text-ink-soft">Have questions about a tour or need help with your booking? Our experienced travel team is here to support you every step of the way.</p>
            <h3 class="ty-touch-title mt-8 text-brand-blue">Get in Touch with Us</h3>
            <dl class="mt-4 space-y-4">
                @if(!empty($site['address']))<div><dt class="ty-contact-term font-bold">Head Office</dt><dd class="ty-contact-value text-ink-soft">{{ $site['address'] }}</dd></div>@endif
                @if(!empty($site['email']))<div><dt class="ty-contact-term font-bold">Customer Support Email:</dt><dd><a class="ty-contact-value text-brand-link underline" href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></dd></div>@endif
                @if(!empty($site['phone']))<div><dt class="ty-contact-term font-bold">Phone:</dt><dd><a class="ty-contact-value text-brand-link underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}">{{ $site['phone_display'] ?: $site['phone'] }}</a></dd></div>@endif
                <div><dt class="ty-touch-title font-bold">Operating Hours:</dt>
                    <dd class="ty-contact-value text-ink-soft">
                        @foreach(['Monday – Friday' => '9:00 AM – 7:00 PM', 'Saturday' => '10:00 AM – 4:00 PM', 'Sunday' => 'Closed (Available via email)'] as $days => $hours)
                            <span class="mt-3 block font-bold text-ink">{{ $days }}:</span>{{ $hours }}
                        @endforeach
                    </dd></div>
            </dl>
        </div>
        <div class="form-on-blue self-start rounded bg-brand-blue p-5 sm:p-8">
            <h2 class="ty-form-title text-center uppercase">Send Us a Message</h2>
            <p class="ty-form-lead mb-6 mt-3 text-center text-sm">Fill out the quick form below and one of our Travel Experts will respond within 24 hours.</p>
            <x-enquiry-form form-id="contact" form-name="contact" :extras="true" submit-label="Send Message"/>
        </div>
    </div>
</section>

@include('partials.fr.counters')
@include('partials.fr.story-tail', ['reviews' => 'plain', 'peek' => true, 'one' => true, 'phoneBackdrop' => true])
@endsection
