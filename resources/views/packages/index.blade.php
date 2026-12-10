@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['title' => 'France’s Best Tours, Built for You', 'lead' => 'Have questions or need help planning your trip? Our team is here to assist you every step of the way.', 'design' => 'hero-packages'])

<section aria-labelledby="list-title">
    <div class="container-x py-14">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="list-title" class="ty-list-title">Your Dream Trip to France Starts Here</h2>
            <p class="ty-list-lead mt-4 text-ink-soft">Explore France’s most iconic routes, tailored for American and Canadian travellers seeking comfort, rich culture, and breathtaking natural scenery. Enjoy carefully curated itineraries, trusted accommodations, and seamless planning—everything needed for a remarkable French journey.</p>
        </div>
        <form method="GET" action="{{ route('packages.index') }}" class="card mt-8 grid items-end gap-4 border border-gray-200 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]" aria-label="Filter packages">
            <div><label for="f-type" class="field-label">Tour type</label>
                <select id="f-type" name="type" class="field-input"><option value="">All tour types</option>@foreach($types as $t)<option value="{{ $t->slug }}" @selected($type?->id === $t->id)>{{ $t->name }}</option>@endforeach</select></div>
            <div><label for="f-dest" class="field-label">Destination</label>
                <select id="f-dest" name="destination" class="field-input"><option value="">All destinations</option>@foreach($destinations as $d)<option value="{{ $d->slug }}" @selected($dest?->id === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div><label for="f-max" class="field-label">Price range</label>
                <select id="f-max" name="max" class="field-input"><option value="">Any price</option>@foreach([3000, 4000, 5000, 6000, 8000] as $v)<option value="{{ $v }}" @selected($max === $v)>Up to ${{ number_format($v) }}</option>@endforeach</select></div>
            <div class="flex gap-2"><button class="btn btn-primary" type="submit">Filter</button>@if($type || $dest || $max)<a class="btn btn-outline" href="{{ route('packages.index') }}">Reset</a>@endif</div>
        </form>

        <p class="mt-6 text-sm text-ink-soft" role="status">Showing {{ $packages->count() }} {{ \Illuminate\Support\Str::plural('Package', $packages->count()) }}</p>
        @if($packages->isEmpty())
            <div class="card mt-4 border border-gray-200 p-8 text-center">
                <p class="text-lg font-bold">No packages match those filters yet.</p>
                <button type="button" class="btn btn-primary mt-4" @click="$store.modal.show()">Ask for a custom quote</button>
            </div>
        @else
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach($packages as $package)<x-package-card :package="$package"/>@endforeach</div>
        @endif
    </div>
</section>

@include('partials.fr.story-tail')
@endsection
