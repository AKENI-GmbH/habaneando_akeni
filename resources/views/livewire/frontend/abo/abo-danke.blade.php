<div id="abo-flow" class="bg-neutral-50 pb-24"
    @if ($m && $stand !== 'bestaetigt' && $abfragen < 40) wire:poll.4s="aktualisiere" @endif>
    <style>
        body:has(#abo-flow) .fixed.bottom-6, body:has(#abo-flow) .fixed.bottom-20 { display: none; }
    </style>

    {{-- Kopfbereich wie in der Anmeldestrecke --}}
    <div class="relative overflow-hidden" style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
        <div class="mx-auto flex max-w-4xl items-end justify-between gap-4 px-5 pb-0 pt-24 sm:px-6 lg:pt-32">
            <h1 class="pb-6 text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">
                Jetzt tanzen<br><span class="italic">lernen!</span>
            </h1>
            <img src="{{ asset('images/header.png') }}" alt="Tanzpaar beim Salsatanzen"
                width="1170" height="944" class="h-28 w-auto object-contain sm:h-44">
        </div>
    </div>

    <div class="mx-auto max-w-4xl px-5 pt-8 sm:px-6">
        @if (!$m)
            <div class="py-6 text-center">
                <h2 class="text-3xl font-bold text-neutral-900">Danke!</h2>
                <p class="mt-3 text-neutral-700">Wir konnten deine Anmeldung gerade nicht anzeigen. Du bekommst eine E-Mail, sobald sie bestätigt ist.
                    Bei Fragen erreichst du uns unter <a href="mailto:info@habaneando.com" class="text-red-800 underline">info@habaneando.com</a>.</p>
            </div>
        @else
            <div class="py-6 text-center">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full {{ $stand === 'bestaetigt' ? 'bg-green-100' : 'bg-amber-100' }}">
                    @if ($stand === 'bestaetigt')
                        <svg class="h-10 w-10 text-green-700" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    @else
                        <svg class="h-10 w-10 animate-pulse text-amber-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" /></svg>
                    @endif
                </div>

                <div role="status" aria-live="polite">
                    @if ($stand === 'bestaetigt')
                        <h2 class="mt-6 text-3xl font-bold text-neutral-900">Deine Anmeldung<br>ist bestätigt!</h2>
                        <p class="mt-3 text-neutral-700">Die Bestätigung mit allen Details haben wir dir per E-Mail geschickt.</p>
                    @else
                        <h2 class="mt-6 text-3xl font-bold text-neutral-900">Danke für deine Anmeldung!</h2>
                        <p class="mt-3 text-neutral-700">Wir bestätigen sie gleich per E-Mail. Das dauert meist nur wenige Sekunden.</p>
                    @endif
                </div>
            </div>

            <div class="rounded-lg border border-neutral-200 bg-white p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-neutral-500">Deine Club-Mitgliedschaft · {{ $m->nummer }}</p>
                        <p class="mt-1 text-xl font-bold text-neutral-900">{{ $m->tarif_text }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-bold text-neutral-900">{{ $m->preis_euro }}</p>
                        <p class="text-sm text-neutral-500">pro Monat</p>
                    </div>
                </div>
                <ul class="mt-4 space-y-1 border-t border-neutral-100 pt-4 text-sm text-neutral-700">
                    @foreach ($kurse as $k)
                        <li>{{ $k }}</li>
                    @endforeach
                </ul>
                <p class="mt-3 text-sm text-neutral-600">Dein Start: <strong>{{ $start }}</strong></p>
            </div>

            @guest('customer')
                <p class="mt-6 text-sm text-neutral-700">
                    <strong>Neu bei uns?</strong> Leg zuerst dein Passwort fest. Den Link dazu findest du in deiner Bestätigungsmail.
                    Danach kannst du dich in deinem Konto einloggen.
                </p>
            @endguest

            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('frontend.konto', ['tab' => 'mitgliedschaft']) }}" class="flex min-h-12 flex-1 items-center justify-center rounded-lg bg-red-800 px-6 text-lg font-semibold text-white hover:bg-red-700">@auth('customer') Zu meinem Konto @else Zum Login @endauth</a>
                <a href="{{ route('frontend.home') }}" class="flex min-h-12 flex-1 items-center justify-center rounded-lg bg-white px-6 text-lg font-semibold text-neutral-900 ring-1 ring-neutral-300 hover:bg-neutral-50">Zur Startseite</a>
            </div>
        @endif

        {{-- Tracking (Teil A, 4.5): kurs_anmeldung – nur mit ABO_TRACKING_ENABLED --}}
        @if ($trackingEvent)
            @include('partials.tracking.datalayer-event', ['payload' => $trackingEvent])
        @endif
    </div>
</div>
