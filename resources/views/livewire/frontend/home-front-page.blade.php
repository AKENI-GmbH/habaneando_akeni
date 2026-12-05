<section>

    {{--
        HERO
        Foto nachpflegen: public/images/hero.webp ablegen (optional zusätzlich hero-640/-1280/-1920.webp).
        Es wird automatisch angezeigt (siehe App\Livewire\Frontend\HomeFrontPage::findHeroImage).
        Ohne Foto: dunkelroter Verlauf + Übergangsbild header.png.
    --}}
    <div class="relative isolate overflow-hidden" style="background: radial-gradient(circle at 50% 30%, #b50314, #270001);">

        @if ($heroImage)
            {{-- Foto randlos oben; läuft nach unten in den dunkelroten Verlauf über --}}
            <div class="absolute inset-x-0 top-0 -z-10 h-[65vh] lg:h-full">
                <img src="{{ $heroImage['src'] }}" srcset="{{ $heroImage['srcset'] }}" sizes="100vw"
                    width="{{ $heroImage['width'] }}" height="{{ $heroImage['height'] }}"
                    alt="Tanzpaar beim Salsatanzen in der Tanzschule Habaneando in Speyer"
                    fetchpriority="high" decoding="async"
                    class="h-full w-full object-cover object-top">
                <div class="absolute inset-0"
                    style="background: linear-gradient(to bottom, rgba(39,0,1,0.35) 0%, rgba(39,0,1,0) 25%, rgba(120,2,12,0.55) 60%, #4a0006 100%);">
                </div>
            </div>
        @endif

        <div class="mx-auto flex max-w-screen-xl flex-col items-center px-5 pb-24 text-center sm:px-6 lg:px-8
            {{ $heroImage ? 'pt-[52vh] lg:min-h-[85vh] lg:justify-end lg:pt-48' : 'pt-24 lg:pt-28' }}">

            @unless ($heroImage)
                {{-- Übergangsbild, bis das neue Hero-Foto da ist --}}
                <img src="{{ asset('images/header.png') }}" width="1170" height="944"
                    alt="Tanzpaar beim Salsatanzen – Tanzschule Habaneando Speyer"
                    fetchpriority="high"
                    class="mb-6 h-auto max-h-[25vh] w-auto max-w-full object-contain lg:max-h-[28vh]">
            @endunless

            <h1 class="text-[1.75rem] font-bold leading-tight text-white drop-shadow min-[400px]:text-3xl sm:text-5xl lg:text-6xl">
                Salsa &amp; Bachata lernen<br class="sm:hidden"> in Speyer
            </h1>
            <p class="mt-4 max-w-2xl text-xl leading-snug tracking-wide text-white/95 drop-shadow sm:text-2xl">
                Karibisches Lebensgefühl – mitten in der Woche!
            </p>

            {{-- Karten nach Katys Entwurf: zentriert, Titel mit Trennlinie, dunkelrote Akzente --}}
            <div class="mt-8 grid w-full max-w-md grid-cols-1 gap-4 lg:mt-12 lg:max-w-6xl lg:grid-cols-3 lg:gap-6">

                <div class="flex flex-col rounded-lg bg-white px-5 py-5 text-center text-neutral-900 shadow-md">
                    <h2 class="text-2xl font-bold">Jetzt mit Tanzen starten!</h2>
                    <div class="my-3 border-t border-neutral-200"></div>
                    <p class="mb-4 text-lg text-neutral-800">Als Paar oder alleine – ganz ohne Vorkenntnisse.</p>
                    <a href="/tanzen/probestunde"
                        class="mt-auto flex min-h-12 w-full items-center justify-center rounded-lg bg-red-800 px-6 py-3 text-xl font-semibold text-white shadow-sm transition hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800 ">
                        Probestunde buchen →
                    </a>
                </div>

                <div class="flex flex-col rounded-lg bg-white px-5 py-5 text-center text-neutral-900 shadow-md">
                    <h2 class="text-2xl font-bold">Anfänger-Kurse</h2>
                    <div class="my-3 border-t border-neutral-200"></div>
                    {{-- Jeder Stil verlinkt auf seine Kursseite und bricht nur als Ganzes um.
                         Flamenco hat (noch) keine eigene Seite und führt auf Solo Tanz (Wunsch Jenny, 05.12.2026). --}}
                    <p class="text-lg text-neutral-800 lg:my-auto">
                        @foreach ([
                            'Salsa Cubana' => '/tanzen/salsa',
                            'Bachata' => '/tanzen/bachata',
                            'Lady Styling' => '/tanzen/lady-style',
                            'Rueda de Casino' => '/tanzen/rueda-de-casino',
                            'Flamenco' => '/tanzen/solo-tanz',
                        ] as $stil => $link)
                            <span class="whitespace-nowrap"><a href="{{ $link }}" class="text-red-800 hover:text-red-600">{{ $stil }}</a>@unless ($loop->last) ·@endunless</span>
                        @endforeach
                    </p>
                    {{-- Button „Anmeldung“ vorübergehend ausgeblendet (Wunsch Katy, 05.12.2026).
                         Wieder einblenden: Blade-Kommentar um den Link entfernen – erst nach Freigabe durch Jenny.
                    <a href="/mitgliedschaft"
                        class="mx-auto mt-4 inline-flex min-h-12 items-center rounded-lg bg-white px-6 py-2 text-xl font-semibold text-red-800 shadow-sm ring-1 ring-inset ring-red-800 transition hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800 lg:mt-auto">
                        Anmeldung →
                    </a>
                    --}}
                </div>

                <div class="flex flex-col rounded-lg bg-white px-5 py-5 text-center text-neutral-900 shadow-md">
                    <h2 class="text-2xl font-bold">Events</h2>
                    <div class="my-3 border-t border-neutral-200"></div>
                    {{-- Handy/Tablet: nebeneinander mit Punkten. Desktop (ab lg = 1024 px): untereinander --}}
                    <p class="flex flex-wrap items-center justify-center text-xl font-medium text-red-800 lg:my-auto lg:flex-col">
                        <a class="inline-flex min-h-12 items-center hover:text-red-600 lg:min-h-10" href="/workshop">Workshops</a>
                        <span class="px-2 lg:hidden" aria-hidden="true">·</span>
                        <a class="inline-flex min-h-12 items-center hover:text-red-600 lg:min-h-10" href="/events">Partys</a>
                        <span class="px-2 lg:hidden" aria-hidden="true">·</span>
                        <a class="inline-flex min-h-12 items-center hover:text-red-600 lg:min-h-10" href="https://salsatanzreise.de/">Tanzreisen</a>
                    </p>
                </div>
            </div>
        </div>

        <div class="absolute inset-x-0 bottom-6 mx-auto max-w-2xl text-center">
            <a href="#next-section" class="inline-flex h-12 w-12 items-center justify-center rounded-full text-white transition hover:bg-white/10" aria-label="Zum nächsten Abschnitt scrollen">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25 12 15.75 4.5 8.25" />
                </svg>
            </a>
        </div>
    </div>


    <div id="next-section" class="bg-zinc-100 px-6 py-24 sm:py-32 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-2xl font-regular leading-7 uppercase">Erlebe Kuba Hautnah</p>
            <h2 class="mt-4 text-3xl font-normal uppercase tracking-tight sm:text-4xl sm:leading-tight">Salsa und
                Bachata Kurse in Speyer</h2>
            <p class="mt-4 text-lg leading-8 text-neutral-600">Ob als Paar oder alleine: Unsere authentischen
                Tanzlehrer begleiten dich mit viel Geduld und Leidenschaft – Schritt für Schritt, auch ohne
                Vorkenntnisse.<br>Nach einer Stunde voller Musik und Bewegung gehst du mit neuer Energie und einem
                Lächeln nach Hause.</p>
            <p class="mt-4 text-lg leading-8 text-neutral-600">Unser Motto: Mit Spaß tanzen lernen und in jeder
                Stunde Fortschritte machen.</p>
            <p class="mt-4 text-lg leading-8 text-neutral-600">Probiere eine Stunde aus und überzeuge dich selbst – wir
                freuen uns auf dich!</p>

            <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row sm:gap-x-6">
                <a href="/tanzen/probestunde"
                    class="rounded-md bg-red-600 px-6 py-3 text-base font-semibold text-white shadow-md transition hover:-translate-y-0.5 hover:bg-red-500 hover:shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Jetzt
                    Schnupperstunde sichern <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('frontend.course.info') }}"
                    class="rounded-md bg-white px-6 py-3 text-base font-semibold text-red-600 shadow-sm ring-1 ring-inset ring-red-600 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Kursübersicht
                </a>
            </div>
            <p class="mt-4 text-sm text-neutral-600">Einfach ausprobieren – den Rest macht die Musik.</p>
        </div>
    </div>


    <div class="bg-white py-12 sm:py-12">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto mt-16 grid max-w-2xl grid-cols-1 gap-x-8 gap-y-20 lg:mx-0 lg:max-w-none lg:grid-cols-3">


                @foreach ($categories->sortBy('id') as $category)
                    <article class="flex flex-col items-start justify-between">
                        <div class="relative w-full">
                            <a href="{{route('frontend.course.category', $category->slug)}}">
                                <img src="{{ $category->header_image }}" alt=""
                                    class="aspect-[16/9] w-full rounded-2xl bg-neutral-100 object-cover sm:aspect-[2/1] lg:aspect-[3/2]">
                                <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-neutral-900/10"></div>
                            </a>
                        </div>
                        <div class="max-w-xl">

                            <div class="group relative">
                                <h3
                                    class="mt-3 text-lg font-semibold leading-6 text-neutral-900 group-hover:text-neutral-600">
                                    <a href="{{route('frontend.course.category', $category->slug)}}">
                                        <span class="absolute inset-0"></span>
                                        {{ $category->name }}
                                    </a>
                                </h3>
                                <p class="mt-5 line-clamp-3 text-sm leading-6 text-neutral-600">{{ $category->short_text }}
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>

    <div class="bg-white py-12 sm:py-12">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto mt-16 grid max-w-2xl grid-cols-1 gap-x-8 gap-y-20 lg:mx-0 lg:max-w-none lg:grid-cols-3">


                @foreach ($posts as $post)
                    <article class="flex flex-col items-start justify-between">
                        <div class="relative w-full">
                            <a href="{{ $post->url }}">
                                <img src="{{ $post->thumbnail }}" alt=""
                                    class="aspect-[16/9] w-full rounded-2xl bg-neutral-100 object-cover sm:aspect-[2/1] lg:aspect-[3/2]">
                                <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-neutral-900/10"></div>
                            </a>
                        </div>
                        <div class="max-w-xl">

                            <div class="group relative">
                                <h3
                                    class="mt-3 text-lg font-semibold leading-6 text-neutral-900 group-hover:text-neutral-600">
                                    <a href="{{ $post->url }}">
                                        <span class="absolute inset-0"></span>
                                        {{ $post->name }}
                                    </a>
                                </h3>
                                <p class="mt-5 line-clamp-3 text-sm leading-6 text-neutral-600">{{ $post->short_text }}
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>

    <livewire:frontend.contact-form />
</section>