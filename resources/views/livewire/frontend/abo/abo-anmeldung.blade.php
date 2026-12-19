@php
    $schritte = \App\Livewire\Frontend\Abo\AboAnmeldung::SCHRITTE;
    $reihenfolge = array_keys($schritte);
    $aktivIndex = array_search($schritt, $reihenfolge);
    $umfaenge = config('abo.umfaenge');
@endphp

<div id="abo-flow" class="bg-neutral-50 pb-40"
    x-on:abo-schritt.window="document.getElementById('abo-fortschritt').scrollIntoView({ behavior: 'smooth' })">
    {{-- Schwebende Kontakt-Buttons (Kalender/Telefon) nur auf dieser Seite ausblenden: sie würden die Preisleiste verdecken --}}
    <style>
        body:has(#abo-flow) .fixed.bottom-6, body:has(#abo-flow) .fixed.bottom-20 { display: none; }
        [x-cloak] { display: none !important; }
    </style>

    {{-- ===== Kopfbereich ===== --}}
    <div class="relative overflow-hidden" style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
        <div class="mx-auto flex max-w-4xl items-end justify-between gap-4 px-5 pb-0 pt-24 sm:px-6 lg:pt-32">
            <h1 class="pb-6 text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">
                Jetzt tanzen<br><span class="italic">lernen!</span>
            </h1>
            <img src="{{ asset('images/header.png') }}" alt="Tanzpaar beim Salsatanzen"
                width="1170" height="944" class="h-28 w-auto object-contain sm:h-44">
        </div>
    </div>

    {{-- ===== Fortschritt A → D ===== --}}
    <nav id="abo-fortschritt" aria-label="Fortschritt" class="scroll-mt-0 border-b border-neutral-200 bg-white">
        <ol class="mx-auto flex max-w-4xl items-start px-3 py-5 sm:px-6">
            @foreach ($schritte as $key => $label)
                @php $i = array_search($key, $reihenfolge); $erledigt = $i < $aktivIndex; $aktiv = $i === $aktivIndex; @endphp
                <li class="relative flex flex-1 flex-col items-center">
                    @if (!$loop->first)
                        <span class="absolute right-1/2 top-5 -z-0 h-0.5 w-full {{ $i <= $aktivIndex ? 'bg-green-600/50' : 'bg-neutral-200' }}"
                            aria-hidden="true"></span>
                    @endif
                    <button type="button" @if ($erledigt && $schritt !== 'D') wire:click="geheZu('{{ $key }}')" @else disabled @endif
                        class="relative z-10 flex h-11 w-11 items-center justify-center rounded-full text-base font-semibold
                            {{ $erledigt ? 'bg-green-700 text-white' : ($aktiv ? 'bg-red-800 text-white' : 'bg-neutral-100 text-neutral-500 ring-1 ring-neutral-200') }}"
                        @if ($aktiv) aria-current="step" @endif aria-label="Schritt {{ $key }}: {{ $label }}">
                        @if ($erledigt)
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        @else
                            {{ $key }}
                        @endif
                    </button>
                    <span class="mt-2 text-xs font-semibold sm:text-sm {{ $erledigt ? 'text-green-700' : ($aktiv ? 'text-red-800' : 'text-neutral-600') }}">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="mx-auto max-w-4xl px-5 pt-6 sm:px-6">
        @if (in_array($schritt, ['B', 'C']))
            <button type="button" wire:click="zurueck"
                class="-ml-2 mb-2 inline-flex min-h-11 items-center rounded-md px-2 text-sm font-semibold text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900">
                ← Zurück zu {{ $schritt === 'B' ? 'Tarif' : 'Kurse' }}
            </button>
        @endif

        {{-- ===== Schritt A: Tarif ===== --}}
        @if ($schritt === 'A')
            <h2 class="text-3xl font-bold text-neutral-900">Wie oft möchtest du tanzen?</h2>
            <p class="mt-1 text-neutral-600">Alle Preise pro Monat</p>

            <div class="mt-6" role="radiogroup" aria-label="Tarif wählen">
                <div class="grid grid-cols-[1.2fr_repeat(3,1fr)] items-end px-3 pb-2 text-center text-sm font-semibold text-neutral-700 sm:px-4">
                    <span class="text-left">Laufzeit</span>
                    @foreach ($umfaenge as $u)
                        <span>{{ $u['kopf'] }}@if ($u['kopf_zusatz'])<br><span class="font-normal text-neutral-500">{{ $u['kopf_zusatz'] }}</span>@endif</span>
                    @endforeach
                </div>

                <div class="space-y-3">
                    @foreach (config('abo.laufzeiten') as $monate => $laufzeitLabel)
                        <div class="grid grid-cols-[1.2fr_repeat(3,1fr)] items-center gap-1 rounded-lg border px-3 py-2 sm:px-4
                            {{ $laufzeit === $monate ? 'border-red-200 bg-red-50' : 'border-neutral-200 bg-white' }}">
                            <span class="font-semibold text-neutral-900">
                                {{ $laufzeitLabel }}
                                @if ($monate === (int) config('abo.vorauswahl.laufzeit'))
                                    <span class="mt-0.5 block w-fit rounded-full bg-red-800 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-white">Preisempfehlung</span>
                                @endif
                            </span>
                            @foreach ($umfaenge as $key => $u)
                                @php $gewaehlt = $laufzeit === $monate && $umfang === $key; @endphp
                                <button type="button" role="radio" aria-checked="{{ $gewaehlt ? 'true' : 'false' }}"
                                    wire:click="waehleTarif({{ $monate }}, '{{ $key }}')"
                                    aria-label="{{ $laufzeitLabel }}, {{ $u['kurz'] }}: {{ config('abo.preise')[$monate][$key] }} Euro pro Monat"
                                    class="min-h-12 rounded-md text-lg font-bold transition
                                        {{ $gewaehlt ? 'bg-red-800 text-white shadow' : 'text-neutral-900 hover:bg-red-100' }}">
                                    {{ config('abo.preise')[$monate][$key] }} €
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ===== Schritt B: Kurse ===== --}}
        @if ($schritt === 'B')
            <h2 class="text-3xl font-bold text-neutral-900">Wähle deine Kurse</h2>
            <p class="mt-1 text-neutral-600">
                {{ $umfaenge[$umfang]['lang'] }}
                · {{ $this->kursLimit ? $this->anzahlGewaehlt() . ' von ' . $this->kursLimit . ' gewählt' : $this->anzahlGewaehlt() . ' gewählt' }}
            </p>

            @error('auswahl')
                <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $message }}</p>
            @enderror

            <div class="mt-6 space-y-4">
                @foreach ($karten as $karte)
                    @php $sid = $karte['subcategory_id']; $aktivKarte = !empty($auswahl[$sid]); @endphp
                    <div wire:key="karte-{{ $sid }}"
                        class="flex gap-4 rounded-lg border bg-white p-3 {{ $aktivKarte ? 'border-red-100 ring-1 ring-red-200' : 'border-neutral-200' }}">
                        <img src="{{ $karte['bild'] }}" alt="" class="h-20 w-20 shrink-0 rounded-md object-cover sm:h-24 sm:w-40">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg font-bold text-neutral-900">{{ $karte['titel'] }}</h3>
                            <label for="termin-{{ $sid }}" class="sr-only">Termin für {{ $karte['titel'] }} wählen</label>
                            <select id="termin-{{ $sid }}" wire:model.live="auswahl.{{ $sid }}"
                                class="mt-2 block min-h-12 w-full rounded-md border-0 bg-red-50/60 py-2 pl-3 pr-8 text-sm font-semibold text-neutral-900 ring-1 ring-inset ring-neutral-200 focus:ring-2 focus:ring-red-800">
                                <option value="">Termin wählen</option>
                                @forelse ($karte['termine'] as $t)
                                    <option value="{{ $t['id'] }}" @disabled($t['gesperrt'])>
                                        {{ $t['text'] }}{{ $t['gesperrt'] ? ' (' . $t['gesperrt'] . ')' : '' }}
                                    </option>
                                @empty
                                    <option value="" disabled>Zurzeit keine Termine</option>
                                @endforelse
                            </select>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($this->kursLimit !== 1)
                <p class="mt-3 text-sm text-neutral-600">
                    Deine Kurse müssen innerhalb von {{ config('abo.max_wochen_zwischen_starts') }} Wochen starten, weil dein Beitrag ab dem ersten Kurs gilt.
                    Für einen anderen Zeitraum stell deine Kurse zuerst zurück auf „Termin wählen“.
                </p>
            @endif
            <p class="mt-3 text-sm text-neutral-500">Kursplätze nach Verfügbarkeit.</p>
        @endif

        {{-- ===== Schritt C: Zahlung ===== --}}
        @if ($schritt === 'C')
            <h2 class="text-3xl font-bold text-neutral-900">Zahlung</h2>

            @if ($abgebrochen)
                <p class="mt-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200" role="status">
                    Die Zahlung wurde abgebrochen – es wurde nichts abgebucht. Du kannst es einfach noch einmal versuchen.
                </p>
            @endif

            @error('zahlung')
                <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $message }}</p>
            @enderror

            <form id="zahlung" wire:submit="weiter" class="mt-6 space-y-4" novalidate>
                <fieldset class="rounded-lg border border-neutral-200 bg-white p-4">
                    <legend class="px-1 font-semibold text-neutral-900">Deine Kontaktdaten</legend>

                    @unless ($eingeloggt)
                        <p class="mb-3 text-sm text-neutral-600">
                            Schon Kundin oder Kunde bei uns?
                            <a href="{{ route('frontend.abo.login') }}" class="font-semibold text-red-800 underline">Anmelden</a>
                            – sonst legen wir dein Konto nach der Zahlung automatisch an.
                        </p>
                    @endunless

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-sm text-neutral-600">Vor- und Nachname</label>
                            <input id="name" type="text" wire:model="name" autocomplete="name"
                                class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-800">
                            @error('name') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-sm text-neutral-600">E-Mail</label>
                            <input id="email" type="email" wire:model="email" autocomplete="email" @readonly($eingeloggt)
                                class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-800 read-only:bg-neutral-100 read-only:text-neutral-600">
                            @error('email')
                                <p class="mt-1 text-sm text-red-800">{{ $message }}</p>
                                @if ($kontoVorhanden)
                                    <a href="{{ route('frontend.abo.login') }}" class="mt-2 inline-flex min-h-11 items-center rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700">Jetzt anmelden</a>
                                @endif
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="telefon" class="block text-sm text-neutral-600">Telefon <span class="text-neutral-400">(optional)</span></label>
                            <input id="telefon" type="tel" wire:model="telefon" autocomplete="tel"
                                class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-800 sm:w-1/2">
                            @error('telefon') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                        </div>
                        @if ($eckdaten['paarkurs'] ?? false)
                            <div class="sm:col-span-2" role="radiogroup" aria-labelledby="tanzrolle-titel">
                                <p id="tanzrolle-titel" class="text-sm text-neutral-600">Im Paarkurs tanze ich als</p>
                                <div class="mt-1 flex gap-3">
                                    @foreach (['frau' => 'Frau', 'mann' => 'Mann'] as $wert => $label)
                                        <label class="flex min-h-12 flex-1 cursor-pointer items-center gap-3 rounded-md px-4 ring-1 ring-inset ring-neutral-300 has-[:checked]:bg-red-50 has-[:checked]:ring-red-800 sm:flex-none">
                                            <input type="radio" wire:model="tanzrolle" value="{{ $wert }}" class="h-5 w-5 border-neutral-400 text-red-800 focus:ring-red-800">
                                            <span class="font-semibold text-neutral-900">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('tanzrolle') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                </fieldset>

                <div class="rounded-lg border border-neutral-200 bg-white p-4">
                    <h3 class="font-semibold text-neutral-900">Deine Auswahl</h3>
                    <ul class="mt-2 space-y-1 text-sm text-neutral-700">
                        @foreach ($gewaehlt as $k)
                            <li><strong>{{ $k['name'] }}:</strong> {{ $k['termin'] }}</li>
                        @endforeach
                    </ul>
                    @if ($eckdaten['kursende'] ?? null)
                        <p class="mt-3 text-sm text-neutral-600">{{ $eckdaten['kursende'] }}</p>
                    @endif
                    <p class="mt-3 text-sm text-neutral-600">
                        Im nächsten Schritt zahlst du per Karte oder Lastschrift. Die Zahlung läuft über unseren Zahlungsanbieter Stripe.
                    </p>
                </div>

                <div class="rounded-lg bg-red-50 p-4 ring-1 ring-red-100">
                    <h3 class="font-semibold text-neutral-900">Hinweis zum Abo</h3>
                    @if ($eckdaten)
                        <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm text-neutral-800">
                            <dt>Start deiner Club-Mitgliedschaft</dt><dd class="font-semibold">{{ $eckdaten['start'] }}</dd>
                            <dt>Erste Abbuchung</dt><dd class="font-semibold">{{ $eckdaten['erste_abbuchung'] }}</dd>
                            <dt>Danach</dt><dd class="font-semibold">monatlich {{ $this->preis }} €</dd>
                            <dt>Mindestlaufzeit bis</dt><dd class="font-semibold">{{ $eckdaten['mindestlaufzeit_bis'] }}</dd>
                        </dl>
                    @endif
                    <p class="mt-3 text-sm text-neutral-700">
                        Nach der Mindestlaufzeit verlängert sich deine Club-Mitgliedschaft automatisch monatlich zum gleichen Preis.
                        Du kannst sie dann jederzeit zum Ende des laufenden Abrechnungsmonats kündigen – ganz einfach in deinem Konto über „Abo kündigen“.
                    </p>

                    <label class="mt-4 flex items-start gap-3">
                        <input type="checkbox" wire:model="agb" class="mt-1 h-5 w-5 rounded border-neutral-400 text-red-800 focus:ring-red-800">
                        <span class="font-semibold text-neutral-900">
                            Ich habe die <a href="{{ route('frontend.page', 'agb') }}" target="_blank" class="text-red-800 underline">AGB</a> gelesen und akzeptiere sie.
                        </span>
                    </label>
                    @error('agb') <p class="ml-8 mt-1 text-sm text-red-800">{{ $message }}</p> @enderror

                    {{-- wire:ignore.self: bleibt aufgeklappt, wenn Livewire den Schritt neu zeichnet --}}
                    <details class="ml-8 mt-2" wire:ignore.self>
                        <summary class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-red-800 underline">Widerrufsbelehrung anzeigen</summary>
                        <div class="mt-1 max-h-96 overflow-y-auto rounded-md bg-white p-4 text-sm leading-relaxed text-neutral-700 ring-1 ring-neutral-200 [&_a]:break-words [&_a]:text-red-800 [&_a]:underline [&_h3]:mt-5 [&_h3]:font-semibold [&_h3]:text-neutral-900 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5">
                            @include('partials.widerruf.belehrung')
                            <p><a href="{{ route('frontend.abo.widerrufsbelehrung') }}#formular" target="_blank">Zum Muster-Widerrufsformular</a></p>
                        </div>
                    </details>

                    @if ($eckdaten['start_in_widerrufsfrist'] ?? false)
                        {{-- Rechtstext: vor Livegang prüfen lassen (docs/abomodell/LIVEGANG.md) --}}
                        <label class="mt-3 flex items-start gap-3">
                            <input type="checkbox" wire:model="sofortbeginn" class="mt-1 h-5 w-5 rounded border-neutral-400 text-red-800 focus:ring-red-800">
                            <span class="text-sm text-neutral-900">
                                Meine Club-Mitgliedschaft beginnt innerhalb der 14-tägigen Widerrufsfrist. Ich verlange ausdrücklich, dass ihr
                                schon vor Ablauf dieser Frist mit der Leistung beginnt. Mir ist bekannt, dass ich bei einem Widerruf die bis dahin
                                erbrachten Leistungen anteilig bezahlen muss.
                            </span>
                        </label>
                        @error('sofortbeginn') <p class="ml-8 mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                    @endif

                    <p class="mt-3 text-xs text-neutral-600">
                        Informationen zum Datenschutz findest du in unserer
                        <a href="{{ route('frontend.page', 'datenschutz') }}" target="_blank" class="underline">Datenschutzerklärung</a>.
                    </p>
                </div>
            </form>
        @endif
    </div>

    <div class="mx-auto mt-6 max-w-4xl px-5 sm:px-6"><x-formularschutz :fangfeld="false" /></div>

    {{-- ===== Feste Leiste unten ===== --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-neutral-200 bg-white/95 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] backdrop-blur">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <p class="whitespace-nowrap font-bold text-neutral-900 {{ $schritt === 'C' ? 'text-xl sm:text-2xl' : 'text-2xl' }}">{{ $this->preis }} € <span class="text-base font-normal text-neutral-600">/ Monat</span></p>
                    <p class="text-xs text-neutral-600 sm:text-sm">{{ $this->tarifText }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="{{ $schritt === 'C' ? 'submit' : 'button' }}" @if ($schritt === 'C') form="zahlung" @else wire:click="weiter" @endif
                        wire:loading.attr="disabled"
                        class="min-h-12 rounded-lg bg-red-800 px-4 text-base font-semibold leading-tight {{ $schritt === 'C' ? 'max-w-[10.5rem] py-2 sm:max-w-none' : '' }} text-white shadow-sm hover:bg-red-700 disabled:opacity-60 sm:text-lg">
                        <span wire:loading.remove>
                            @switch($schritt)
                                @case('A') Weiter zur Kurswahl → @break
                                @case('B') Weiter zur Zahlung → @break
                                @case('C') Zahlungspflichtig bestellen @break
                            @endswitch
                        </span>
                        <span wire:loading>{{ $schritt === 'C' ? 'Weiter zu Stripe …' : 'Einen Moment …' }}</span>
                    </button>
                </div>
        </div>
    </div>

</div>
