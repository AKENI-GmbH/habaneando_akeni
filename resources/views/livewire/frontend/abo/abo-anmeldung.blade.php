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
        body:has(#abo-flow) .fixed.bottom-6 { display: none; }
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
                        class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full text-base font-semibold
                            {{ $erledigt ? 'bg-green-700 text-white' : ($aktiv ? 'bg-red-700 text-white' : 'bg-neutral-100 text-neutral-500 ring-1 ring-neutral-200') }}"
                        @if ($aktiv) aria-current="step" @endif aria-label="Schritt {{ $key }}: {{ $label }}">
                        @if ($erledigt)
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        @else
                            {{ $key }}
                        @endif
                    </button>
                    <span class="mt-2 text-xs font-semibold sm:text-sm {{ $erledigt ? 'text-green-700' : ($aktiv ? 'text-red-700' : 'text-neutral-600') }}">{{ $label }}</span>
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
                            <span class="font-semibold text-neutral-900">{{ $laufzeitLabel }}</span>
                            @foreach ($umfaenge as $key => $u)
                                @php $gewaehlt = $laufzeit === $monate && $umfang === $key; @endphp
                                <button type="button" role="radio" aria-checked="{{ $gewaehlt ? 'true' : 'false' }}"
                                    wire:click="waehleTarif({{ $monate }}, '{{ $key }}')"
                                    aria-label="{{ $laufzeitLabel }}, {{ $u['kurz'] }}: {{ config('abo.preise')[$monate][$key] }} Euro pro Monat"
                                    class="min-h-12 rounded-md text-lg font-bold transition
                                        {{ $gewaehlt ? 'bg-red-700 text-white shadow' : 'text-neutral-900 hover:bg-red-100' }}">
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
                        class="flex gap-4 rounded-lg border bg-white p-3 {{ $aktivKarte ? 'border-red-300 ring-1 ring-red-200' : 'border-neutral-200' }}">
                        <img src="{{ $karte['bild'] }}" alt="" class="h-20 w-20 shrink-0 rounded-md object-cover sm:h-24 sm:w-40">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg font-bold text-neutral-900">{{ $karte['titel'] }}</h3>
                            <label for="termin-{{ $sid }}" class="sr-only">Termin für {{ $karte['titel'] }} wählen</label>
                            <select id="termin-{{ $sid }}" wire:model.live="auswahl.{{ $sid }}"
                                class="mt-2 block min-h-12 w-full rounded-md border-0 bg-red-50/60 py-2 pl-3 pr-8 text-sm font-semibold text-neutral-900 ring-1 ring-inset ring-neutral-200 focus:ring-2 focus:ring-red-700">
                                <option value="">Termin wählen</option>
                                @forelse ($karte['termine'] as $t)
                                    <option value="{{ $t['id'] }}" @disabled($t['ausgebucht'])>
                                        {{ $t['text'] }}{{ $t['ausgebucht'] ? ' (ausgebucht)' : '' }}
                                    </option>
                                @empty
                                    <option value="" disabled>Zurzeit keine Termine</option>
                                @endforelse
                            </select>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-sm text-neutral-500">Kursplätze nach Verfügbarkeit.</p>
        @endif

        {{-- ===== Schritt C: Zahlung ===== --}}
        @if ($schritt === 'C')
            <h2 class="text-3xl font-bold text-neutral-900">Zahlung</h2>

            <form id="zahlung" wire:submit="weiter" class="mt-6 space-y-4" novalidate>
                <fieldset class="rounded-lg border border-neutral-200 bg-white p-4">
                    <legend class="px-1 font-semibold text-neutral-900">Name und E-Mail</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-sm text-neutral-600">Vor- und Nachname</label>
                            <input id="name" type="text" wire:model="name" autocomplete="name"
                                class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-700">
                            @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-sm text-neutral-600">E-Mail</label>
                            <input id="email" type="email" wire:model="email" autocomplete="email"
                                class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-700">
                            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rounded-lg border border-neutral-200 bg-white p-4"
                    x-data="{ iban: @entangle('iban'), get ok() { return window.aboIbanOk(this.iban) }, get leer() { return !this.iban || this.iban.replace(/\s/g,'').length < 5 } }">
                    <legend class="px-1 font-semibold text-neutral-900">SEPA-Lastschrift</legend>
                    <label for="iban" class="block text-sm text-neutral-600">IBAN</label>
                    <input id="iban" type="text" x-model="iban" inputmode="text" autocomplete="off" spellcheck="false"
                        placeholder="DE00 0000 0000 0000 0000 00"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 font-mono uppercase tracking-wider ring-1 ring-inset focus:ring-2"
                        :class="leer ? 'ring-neutral-300 focus:ring-red-700' : (ok ? 'ring-green-600 focus:ring-green-600' : 'ring-red-400 focus:ring-red-700')">
                    <p class="mt-1 text-sm" x-show="!leer" x-cloak :class="ok ? 'text-green-700' : 'text-red-700'"
                        x-text="ok ? 'IBAN-Format ist gültig.' : 'Diese IBAN scheint nicht zu stimmen.'"></p>
                    @error('iban') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    <p class="mt-2 rounded bg-amber-50 px-3 py-2 text-xs text-amber-900 ring-1 ring-amber-200">
                        <strong>Demo:</strong> Die IBAN wird nur geprüft, nicht gespeichert. Es wird nichts abgebucht.
                        {{-- PLATZHALTER vor Livegang: SEPA-Mandatstext inkl. Gläubiger-ID und Mandatsreferenz (Text liefert Jenny/Katy) --}}
                        <br><strong>[Platzhalter: SEPA-Mandatstext mit Gläubiger-ID – folgt]</strong>
                    </p>
                </fieldset>

                <div class="rounded-lg bg-red-50 p-4 ring-1 ring-red-100">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" wire:model="agb" class="mt-1 h-5 w-5 rounded border-neutral-400 text-red-700 focus:ring-red-700">
                        <span class="font-semibold text-neutral-900">
                            Ich habe die <a href="{{ route('frontend.page', 'agb') }}" target="_blank" class="text-red-700 underline">AGB</a> gelesen und akzeptiere sie.
                        </span>
                    </label>
                    @error('agb') <p class="ml-8 mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    <p class="mt-3 text-sm text-neutral-700">
                        Ohne fristgerechte Kündigung verlängert sich dein Vertrag auf unbestimmte Zeit.
                        Danach kannst du jederzeit mit einer Frist von einem Monat kündigen.
                    </p>
                    {{-- PLATZHALTER vor Livegang: Widerrufsbelehrung + Link Datenschutzerklärung (Rechtstexte liefert Katy) --}}
                    <p class="mt-2 text-xs text-neutral-500">[Platzhalter: Widerrufsbelehrung und Hinweis zur Datenschutzerklärung – folgt]</p>
                </div>
            </form>
        @endif

        {{-- ===== Schritt D: Bestätigung ===== --}}
        @if ($schritt === 'D')
            <div class="py-6 text-center">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-green-100">
                    <svg class="h-10 w-10 text-green-700" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </div>
                <h2 class="mt-6 text-3xl font-bold text-neutral-900">Deine Anmeldung<br>ist bestätigt!</h2>
            </div>

            <div class="rounded-lg border border-neutral-200 bg-white p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-neutral-500">Deine Kurse</p>
                        <p class="mt-1 text-2xl font-bold text-neutral-900">{{ collect($gewaehlt)->pluck('kurz')->implode(' + ') }}</p>
                        <p class="mt-2 text-neutral-600">{{ $this->tarifText }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-bold text-neutral-900">{{ $this->preis }} €</p>
                        <p class="text-sm text-neutral-500">pro Monat</p>
                    </div>
                </div>
                <ul class="mt-4 space-y-1 border-t border-neutral-100 pt-4 text-sm text-neutral-700">
                    @foreach ($gewaehlt as $k)
                        <li><strong>{{ $k['kurz'] }}:</strong> {{ $k['termin'] }}</li>
                    @endforeach
                </ul>
                @if (!empty($gewaehlt))
                    <p class="mt-3 text-sm text-neutral-600">Dein Start: <strong>{{ $gewaehlt[0]['start']->format('d.m.Y') }}</strong></p>
                @endif
            </div>

            {{-- Tracking (Teil A, 4.5): kurs_anmeldung – in der Demo per ABO_TRACKING_ENABLED abgeschaltet --}}
            @if (config('abo.tracking_enabled'))
                @include('partials.tracking.datalayer-event', ['payload' => $this->trackingPayload()])
            @endif
        @endif
    </div>

    {{-- ===== Feste Leiste unten ===== --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-neutral-200 bg-white/95 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] backdrop-blur">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-5 py-4 sm:px-6">
            @if ($schritt === 'D')
                <a href="{{ route('frontend.home') }}"
                    class="flex min-h-12 w-full items-center justify-center rounded-lg bg-red-700 px-6 text-lg font-semibold text-white hover:bg-red-600">
                    Zur Startseite
                </a>
            @else
                <div class="min-w-0">
                    <p class="whitespace-nowrap text-2xl font-bold text-neutral-900">{{ $this->preis }} € <span class="text-base font-normal text-neutral-600">/ Monat</span></p>
                    <p class="text-xs text-neutral-600 sm:text-sm">{{ $this->tarifText }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="{{ $schritt === 'C' ? 'submit' : 'button' }}" @if ($schritt === 'C') form="zahlung" @else wire:click="weiter" @endif
                        wire:loading.attr="disabled"
                        class="min-h-12 rounded-lg bg-red-700 px-4 text-base font-semibold text-white shadow-sm hover:bg-red-600 disabled:opacity-60 sm:text-lg">
                        @switch($schritt)
                            @case('A') Weiter zur Kurswahl → @break
                            @case('B') Weiter zur Zahlung → @break
                            @case('C') Zahlungspflichtig buchen @break
                        @endswitch
                    </button>
                </div>
            @endif
        </div>
    </div>

    <script>
        // IBAN-Prüfung im Browser (Mod 97), gleiche Logik wie AboAnmeldung::istGueltigeIban()
        window.aboIbanOk = function (wert) {
            const iban = (wert || '').replace(/\s+/g, '').toUpperCase();
            if (!/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/.test(iban)) return false;
            if (iban.startsWith('DE') && iban.length !== 22) return false;
            const zahl = (iban.slice(4) + iban.slice(0, 4)).replace(/[A-Z]/g, c => (c.charCodeAt(0) - 55).toString());
            let rest = 0;
            for (let i = 0; i < zahl.length; i += 7) rest = parseInt(rest + zahl.substring(i, i + 7), 10) % 97;
            return rest === 1;
        };
    </script>
</div>
