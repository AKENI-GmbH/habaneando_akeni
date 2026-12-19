@section('title', '– Probestunde buchen')

{{-- Reihenfolge und Beschriftung der Tanzstile: config/habaneando.php · Termine, Preise und Bilder: Admin · Dauer im Hero: fester Text (Jenny 19.12.2026) --}}
<div x-data="{
    offen: window.location.hash === '#flexibler-termin',
    anfragen(stil = null) {
        this.offen = true;
        if (stil) this.$dispatch('anfrage-stil', stil);
        this.$nextTick(() => this.$refs.formular.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    },
}">
    <div class="relative isolate overflow-hidden bg-neutral-900">
        <img src="{{ $titelbild }}" alt="" fetchpriority="high" class="absolute inset-0 -z-10 h-full w-full object-cover">
        <div class="absolute inset-0 -z-10" style="background: linear-gradient(to right, rgba(39,0,1,0.9), rgba(120,2,12,0.6));"></div>
        <div class="mx-auto max-w-screen-xl px-5 pb-10 pt-28 sm:px-6 lg:px-8 lg:pb-16 lg:pt-44">
            <h1 class="text-4xl font-bold text-white drop-shadow sm:text-5xl lg:text-6xl">Probestunde buchen</h1>
            <p class="mt-4 max-w-xl text-lg leading-snug text-white sm:text-xl">Lerne unsere Tanzschule, unsere Tanzlehrer und die ersten Basics deines Lieblingstanzes kennen.</p>
            <dl class="mt-6 flex flex-wrap gap-x-8 gap-y-2 text-lg font-semibold text-white">
                <div><dt class="sr-only">Dauer</dt><dd>45 Minuten</dd></div>
                @if ($preis)
                    <div class="border-l border-white/50 pl-8"><dt class="sr-only">Preis</dt><dd>{{ $preis }} pro Person</dd></div>
                @endif
            </dl>
        </div>
    </div>

    <div class="mx-auto grid max-w-screen-xl gap-10 px-5 py-10 sm:px-6 lg:grid-cols-3 lg:px-8 lg:py-14">
        <div class="lg:col-span-2">
            <h2 class="text-2xl font-bold text-neutral-900 sm:text-3xl">Unsere nächsten Probestunden</h2>
            <div class="mt-3 h-1 w-24 rounded-full bg-red-800" aria-hidden="true"></div>

            <ul role="list" class="mt-6 space-y-4">
                @foreach ($stile as $stil)
                    <li class="overflow-hidden rounded-xl bg-white ring-1 ring-neutral-200" x-data="{ mehr: false }">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3 p-3 sm:flex-nowrap">
                            <img src="{{ $stil['bild'] }}" alt="" loading="lazy" class="h-20 w-24 shrink-0 rounded-lg bg-neutral-100 object-cover sm:w-28">
                            <div class="min-w-0 flex-1">
                                <h3 class="text-lg font-bold leading-tight text-neutral-900">{{ $stil['name'] }}</h3>
                                @if ($stil['zusatz']) <p class="text-sm text-neutral-600">{{ $stil['zusatz'] }}</p> @endif
                                @if ($stil['termine'])
                                    <p class="mt-1 font-medium text-neutral-900">{{ $stil['termine'][0]['text'] }}</p>
                                @else
                                    <p class="mt-1 text-neutral-600">Termin folgt</p>
                                @endif
                            </div>
                            @if ($stil['termine'])
                                <a href="{{ $stil['termine'][0]['link'] }}" aria-label="{{ $stil['name'] }}, {{ $stil['termine'][0]['text'] }}: jetzt buchen"
                                    class="flex min-h-12 w-full items-center justify-center whitespace-nowrap rounded-lg bg-red-800 px-5 font-semibold text-white transition hover:bg-red-700 sm:w-40">Jetzt buchen&nbsp;→</a>
                            @else
                                <button type="button" x-on:click="anfragen(@js($stil['name']))" aria-label="{{ $stil['name'] }}: jetzt anfragen"
                                    class="flex min-h-12 w-full items-center justify-center whitespace-nowrap rounded-lg bg-white px-5 font-semibold text-red-800 ring-1 ring-inset ring-red-800 transition hover:bg-red-50 sm:w-40">Jetzt anfragen</button>
                            @endif
                        </div>

                        @if (count($stil['termine']) > 1)
                            <div class="border-t border-neutral-200">
                                <button type="button" x-on:click="mehr = !mehr" x-bind:aria-expanded="mehr"
                                    class="flex min-h-11 w-full items-center justify-between px-4 text-sm font-semibold text-red-800 hover:bg-red-50">
                                    <span>{{ count($stil['termine']) === 2 ? '1 weiterer Termin' : count($stil['termine']) - 1 . ' weitere Termine' }}</span>
                                    <svg class="h-5 w-5 transition" x-bind:class="mehr && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                                </button>
                                <ul role="list" x-show="mehr" style="display: none" class="divide-y divide-neutral-100 border-t border-neutral-100 px-4">
                                    @foreach (array_slice($stil['termine'], 1) as $termin)
                                        <li class="flex items-center justify-between gap-4 py-1">
                                            <span class="text-neutral-900">{{ $termin['text'] }}</span>
                                            <a href="{{ $termin['link'] }}" aria-label="{{ $stil['name'] }}, {{ $termin['text'] }}: buchen" class="inline-flex min-h-11 items-center font-semibold text-red-800 underline hover:text-red-700">Buchen</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <aside id="flexibler-termin" class="lg:pt-16">
            <div class="rounded-xl bg-neutral-100 p-5" x-show="!offen">
                <h2 class="text-xl font-bold text-neutral-900">Passt der Termin nicht für dich?</h2>
                <p class="mt-2 text-neutral-700">Dann schreibe uns gerne! Wir vereinbaren mit dir einen flexiblen Termin.</p>
                <button type="button" x-on:click="anfragen()"
                    class="mt-4 min-h-12 w-full rounded-lg bg-white px-4 font-semibold text-red-800 ring-1 ring-inset ring-red-800 transition hover:bg-red-50">Flexiblen Termin anfragen</button>
            </div>
            <div x-ref="formular" x-show="offen" style="display: none" class="scroll-mt-6">
                <h2 class="mb-4 text-xl font-bold text-neutral-900">Flexiblen Termin anfragen</h2>
                <livewire:frontend.probestunde-anfrage />
            </div>
        </aside>
    </div>
</div>
