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
            <div class="absolute inset-x-0 top-0 -z-10 h-[50vh] lg:h-full">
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

        {{-- Höhe: Handy und Tablet mindestens 65 %, Desktop 70 % des Bildschirms (Wunsch Jenny, 17.12.2026) --}}
        <div class="mx-auto flex min-h-[65svh] max-w-screen-xl flex-col items-center px-5 pb-8 text-center sm:px-6 lg:px-8 lg:pb-10
            {{ $heroImage ? 'justify-end pt-[30vh] lg:min-h-[70svh] lg:items-start lg:pt-48 lg:text-left' : 'justify-center pt-8 lg:grid lg:min-h-[70svh] lg:grid-cols-2 lg:gap-8 lg:pt-28 lg:text-left' }}">

            @unless ($heroImage)
                {{-- Übergangsbild, bis das neue Hero-Foto da ist --}}
                <img src="{{ asset('images/header.png') }}" width="1170" height="944"
                    alt="Tanzpaar beim Salsatanzen – Tanzschule Habaneando Speyer"
                    fetchpriority="high"
                    class="mb-4 h-auto max-h-[27svh] w-auto max-w-[68%] object-contain lg:order-2 lg:mb-0 lg:max-h-[50vh] lg:max-w-full lg:justify-self-end">
            @endunless

            <div class="w-full max-w-xl">
                <h1 class="text-[1.75rem] font-bold leading-tight text-white drop-shadow min-[400px]:text-3xl sm:text-5xl xl:text-6xl">
                    Salsa &amp; Bachata lernen<br class="sm:hidden"> in Speyer
                </h1>
                <p class="mt-2 text-lg leading-snug text-white/95 drop-shadow sm:mt-4 sm:text-2xl">
                    Mit oder ohne Tanzpartner – ganz ohne Vorkenntnisse.
                </p>
                <a href="/tanzen/probestunde"
                    class="mt-4 inline-flex min-h-12 sm:mt-8 sm:min-h-14 w-full items-center justify-center gap-2 rounded-lg bg-red-800 px-6 py-3 text-xl font-semibold text-white shadow-lg ring-1 ring-white/40 transition hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto sm:px-10 sm:text-2xl">
                    Jetzt Probestunde buchen <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </div>

    <div id="next-section" class="bg-white px-5 py-6 sm:px-6 lg:px-8 lg:py-12">
        <div class="mx-auto max-w-screen-xl">
            <h2 class="text-center text-3xl font-bold tracking-tight text-neutral-900">Unsere Tanzkurse</h2>
            <div class="mx-auto mt-3 h-1 w-24 rounded-full bg-red-800" aria-hidden="true"></div>

            {{-- Handy: Liste mit kleinem Bild und Pfeil. Ab 768 px: Kacheln nebeneinander. Inhalte: config/habaneando.php --}}
            <ul role="list" class="mt-5 space-y-3 md:mt-8 md:grid md:grid-cols-5 md:gap-4 md:space-y-0 lg:gap-6">
                @foreach ($tanzkurse as $kurs)
                    <li>
                        <a href="{{ $kurs['link'] }}"
                            class="group flex items-center gap-4 overflow-hidden rounded-xl bg-white ring-1 ring-neutral-200 transition hover:shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800 md:block md:ring-0">
                            <img src="{{ $kurs['bild'] }}" alt="" loading="lazy"
                                class="h-20 w-28 shrink-0 bg-neutral-100 object-cover md:h-36 md:w-full lg:h-52">
                            <span class="flex-1 text-lg font-semibold text-neutral-900 md:flex md:min-h-14 md:items-center md:justify-center md:bg-red-800 md:px-2 md:text-center md:text-base md:leading-tight md:text-white md:transition md:group-hover:bg-red-700 lg:text-lg">{{ $kurs['name'] }}</span>
                            <span class="pr-4 text-2xl text-red-800 md:hidden" aria-hidden="true">›</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <p class="mt-8 text-center">
                <a href="{{ route('frontend.course.info') }}" class="inline-flex min-h-11 items-center font-semibold text-red-800 underline underline-offset-4 hover:text-red-700">Unsere Anfängerkurse&nbsp;→</a>
            </p>
        </div>
    </div>

    {{-- Bleibt aus SEO- und GEO-Gründen auf der Startseite. Texte nicht kürzen oder entfernen. --}}
    <div class="bg-zinc-100 px-6 py-24 sm:py-32 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-2xl font-regular leading-7 uppercase">Erlebe Kuba Hautnah</p>
            <h2 class="mt-4 text-3xl font-normal uppercase tracking-tight sm:text-4xl sm:leading-tight">Salsa &amp;
                Bachata Tanzkurse in Speyer</h2>
            <p class="mt-4 text-lg leading-8 text-neutral-600">Ob als Paar oder alleine – mit Geduld und
                Leidenschaft begleiten wir dich Schritt für Schritt, auch ohne Vorkenntnisse.</p>
            <p class="mt-4 text-lg leading-8 text-neutral-600">Entdecke mehr Selbstvertrauen, ein neues Körpergefühl
                und pure Lebensfreude.</p>

            <div class="mt-10">
                <a href="/tanzen/probestunde"
                    class="inline-flex min-h-12 items-center rounded-md bg-red-800 px-6 py-3 text-base font-semibold text-white shadow-md transition hover:-translate-y-0.5 hover:bg-red-700 hover:shadow-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800">Jetzt Probestunde buchen&nbsp;<span aria-hidden="true">→</span>
                </a>
            </div>
            <p class="mt-4 text-sm text-neutral-600">Einfach ausprobieren – den Rest macht die Musik.</p>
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