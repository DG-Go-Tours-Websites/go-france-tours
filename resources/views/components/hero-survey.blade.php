{{-- Home hero survey, styled like gofrancetours.com: white card with thick red top and bottom borders, centred question, fixed-size tiles
     (sizes and type measured on the source: 680px card, 138x142 tiles, 126x130 on phones)
     (flag images when the option icon is an image path). Same Alpine logic (heroQuiz) and the same <x-enquiry-form> as
     <x-hero-quiz>, so every answer still posts to POST /enquiry. --}}
@php $steps = \App\Models\QuizStep::forQuiz(); $first = $steps[0] ?? null; @endphp
<section id="quote" aria-labelledby="quiz-title" class="scroll-mt-28 rounded-[5px] border-y-[10px] border-brand-red bg-white text-brand-navy shadow-2xl"
         x-data="heroQuiz(@js($steps))" x-ref="card">
    <h2 id="quiz-title" class="sr-only">Find your France vacation: quick survey</h2>
    <div class="p-5">
        <noscript>
            <p class="text-center text-sm font-bold">Tell us about your trip and we will send a quote.</p>
            <div class="mt-3"><x-enquiry-form form-id="hero-plain" form-name="hero_quiz" :extras="true" :in-noscript="true"/></div>
        </noscript>

        {{-- First question rendered on the server (fast first paint); Alpine swaps in the live version, which looks the same --}}
        @if($first)
            <div x-show="!ready" x-ref="ssr" inert aria-hidden="true">
                <p class="{{ $first['type'] === 'tiles' ? 'quiz-question' : 'quiz-question-field' }}">{{ $first['question'] }}</p>
                @if($first['type'] === 'tiles')
                    <div class="quiz-tiles">
                        @foreach($first['options'] as $o)
                            <span class="quiz-tile">
                                @if($o['img'])<img src="{{ $o['img'] }}" alt="" width="50" height="50" class="size-[50px]">@elseif($o['svg'])<span class="text-brand-blue">{!! $o['svg'] !!}</span>@else<span class="text-3xl">{{ $o['icon'] }}</span>@endif
                                {{ $o['label'] }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div x-cloak :style="!touched && holdH ? 'min-height:' + holdH + 'px' : ''">
            <template x-if="!onForm && step">
                <fieldset :class="touched && 'animate-fade-up'" :key="i">
                    <legend class="w-full" :class="step.type === 'tiles' ? 'quiz-question' : 'quiz-question-field'" x-text="step.question"></legend>
                    <p class="sr-only" x-text="'Question ' + (i + 1) + ' of ' + total"></p>
                    <div x-show="step.type === 'tiles'" class="quiz-tiles">
                        <template x-for="(o, idx) in step.options" :key="o.label">
                            <button type="button" @click="pick(o.label)" :data-autofocus="idx === 0 ? '' : null"
                                    class="quiz-tile"
                                    :class="answers[step.key] === o.label && 'quiz-tile-on'" :aria-pressed="answers[step.key] === o.label">
                                <img x-show="o.img" :src="o.img" alt="" width="50" height="50" class="size-[50px]">
                                <span x-show="!o.img && o.svg" class="text-brand-blue" x-html="o.svg" aria-hidden="true"></span>
                                <span x-show="!o.img && !o.svg" class="text-3xl" x-text="o.icon" aria-hidden="true"></span>
                                <span x-text="o.label"></span>
                            </button>
                        </template>
                    </div>
                    <div x-show="step.type === 'dropdown'" class="mt-5">
                        <label class="sr-only" :for="'q-' + step.key" x-text="step.question"></label>
                        <select :id="'q-' + step.key" class="quiz-select" x-model="answers[step.key]" @change="$nextTick(() => next())" data-autofocus>
                            <option value="">Please select...</option>
                            <template x-for="o in step.options" :key="o.label"><option :value="o.label" x-text="o.label"></option></template>
                        </select>
                        <button type="button" x-show="answers[step.key]" class="btn btn-primary mt-3 w-full" @click="next()">Next</button>
                    </div>
                    <p class="mt-3 text-center"><button type="button" x-show="i > 0" @click="back()" class="text-sm font-bold text-brand-blue underline underline-offset-2">&larr; Back</button></p>
                </fieldset>
            </template>
            <template x-if="onForm">
                <div :class="touched && 'animate-fade-up'" class="mx-auto max-w-lg">
                    <p class="text-center text-lg font-bold">Where should we send your exclusive package deals?</p>
                    <div class="mt-3"><x-enquiry-form form-id="hero-quiz" form-name="hero_quiz" :quiz="true" :eager="true" submit-label="Send My Free Quote"/></div>
                    <p class="mt-2 text-center"><button type="button" @click="back()" class="text-sm font-bold text-brand-blue underline underline-offset-2">&larr; Back</button></p>
                </div>
            </template>
        </div>
    </div>
</section>
