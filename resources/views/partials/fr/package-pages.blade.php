{{-- Phones, home page: one tour type's packages stacked, five to a page, measured on gofrancetours.com (340px cards 30px
     apart, count line above, page numbers below). Without JavaScript every package is listed.
     $flush (Coach Tours page): the full width of the container. --}}
@php $per = 5; $count = $list->count(); $pages = (int) ceil($count / $per); @endphp
<div class="min-w-0 {{ empty($flush) ? 'px-[9px] pt-2.5' : '' }} sm:hidden" x-data="{ page: 1, go(n) { this.page = n; this.$nextTick(() => this.$refs.count.scrollIntoView({ block: 'start' })) } }">
    <p x-ref="count" class="scroll-mt-24 text-base leading-6 text-ink-soft" aria-live="polite"
       x-text="`Showing ${(page - 1) * {{ $per }} + 1}–${Math.min(page * {{ $per }}, {{ $count }})} of {{ $count }} Packages`">Showing 1–{{ min($per, $count) }} of {{ $count }} Packages</p>
    <ul class="mt-5 grid grid-cols-1 gap-[30px]">
        @foreach($list as $p)
            <x-tour-slide :package="$p" x-show="page === {{ intdiv($loop->index, $per) + 1 }}"/>
        @endforeach
    </ul>
    @if($pages > 1)
        <nav class="mb-12 mt-[38px] flex items-center justify-center gap-[13px] font-playfair text-xs" aria-label="{{ $label }} package pages">
            <button type="button" class="h-[26px] w-[22px] text-[13px] text-brand-page-link disabled:cursor-default" aria-label="Previous page" :disabled="page === 1" @click="go(page - 1)">&lt;</button>
            @for($n = 1; $n <= $pages; $n++)
                <button type="button" class="size-[26px] rounded-[2px] border" aria-label="Page {{ $n }}" :aria-current="page === {{ $n }} ? 'page' : false" @click="go({{ $n }})"
                        :class="page === {{ $n }} ? 'border-brand-page-link bg-brand-blue text-white shadow-md' : 'border-transparent text-brand-page-text'">{{ $n }}</button>
            @endfor
            <button type="button" class="h-[26px] w-[22px] text-[13px] text-brand-page-link disabled:cursor-default" aria-label="Next page" :disabled="page === {{ $pages }}" @click="go(page + 1)">&gt;</button>
        </nav>
    @endif
</div>
