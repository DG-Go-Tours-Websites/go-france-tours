{{-- Why Us intro rows, measured on the source: text level with the top of a 400px photo, 40px between the two rows;
     on phones the text comes first. $s['flip'] = picture right (the first row). The brand name is bold, as there. --}}
@php $first = ! empty($s['flip']); @endphp
<section aria-labelledby="s{{ $n }}">
    <div @class(['container-x grid items-start gap-[25px] max-sm:px-[10px] lg:grid-cols-2 lg:gap-[30px]', 'pb-5 pt-[45px] lg:pt-[90px]' => $first, 'pb-[45px] pt-5 lg:pb-[90px]' => ! $first])>
        <div @class(['lg:pr-[70px]' => $first, 'lg:order-last lg:px-10' => ! $first])>
            <h2 id="s{{ $n }}" class="ty-intro-title max-w-[20.625rem] text-brand-blue">{{ $s['title'] }}</h2>
            @foreach(preg_split('/\n{2,}/', $s['text']) as $para)
                <p @class(['ty-intro-text text-ink-soft', 'mt-5 lg:mt-[23px]' => $loop->first, 'mt-4 lg:mt-5' => ! $loop->first])>{!! str_replace('At '.e($site['brand_name']), 'At <strong>'.e($site['brand_name']).'</strong>', e($para)) !!}</p>
            @endforeach
        </div>
        @if(! empty($s['image']))
            <x-picture :path="$s['image']" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="h-[25rem] w-full object-cover"/>
        @endif
    </div>
</section>
