<div>
    {{-- Flacher Kopf wie auf den Abo-Seiten statt der hohen leeren Fläche --}}
    <div style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
        <div class="mx-auto max-w-7xl px-4 pb-8 pt-24 sm:px-6 lg:px-8 lg:pt-32">
            <h1 class="text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">{{ $page->name }}</h1>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 pb-20 pt-8 sm:px-6 lg:px-8">
        <nav class="flex flex-wrap gap-2" aria-label="Konto">
            @foreach (['konto' => ['Mein Konto', route('frontend.konto')], 'mitgliedschaft' => ['Meine Club-Mitgliedschaft', route('frontend.konto', ['tab' => 'mitgliedschaft'])]] as $tab => [$label, $link])
                <a href="{{ $link }}" @if ($activeTab === $tab) aria-current="page" @endif @class([
                    'inline-flex min-h-11 items-center rounded-md px-4 text-sm font-semibold',
                    'bg-red-800 text-white' => $activeTab === $tab,
                    'text-neutral-700 ring-1 ring-neutral-300 hover:bg-neutral-50' => $activeTab !== $tab,
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($activeTab === 'konto')
            <div class="mt-8 max-w-4xl space-y-10">
                <h2 class="text-xl font-bold text-neutral-900 sm:text-2xl">Willkommen in deinem Habaneando-Konto, {{ trim($kunde->first_name) }}</h2>

                @if ($neu)
                    <a href="{{ route('frontend.konto', ['tab' => 'mitgliedschaft']) }}" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 rounded-lg bg-red-50 p-4 text-neutral-900 ring-1 ring-red-100 hover:ring-red-800">
                        <span><strong>Club-Mitgliedschaft {{ $neu->nummer }}</strong> ·
                            {{ $neu->status === 'cancelled' && $neu->ends_at ? 'gekündigt zum ' . \App\Services\Abo\AboTermine::datum($neu->ends_at) : $neu->status_text }}</span>
                        <span class="font-semibold text-red-800">Details →</span>
                    </a>
                @endif

                <section aria-labelledby="meine-buchungen">
                    <h3 id="meine-buchungen" class="text-lg font-bold text-neutral-900">Meine Buchungen</h3>
                    @if ($kommende->isEmpty())
                        <p class="mt-3 text-sm text-neutral-700">Du hast gerade keine laufenden oder kommenden Buchungen.
                            @if ($neu) Die Kurse deiner Club-Mitgliedschaft findest du unter „Meine Club-Mitgliedschaft“. @endif</p>
                    @else
                        @include('livewire.frontend.auth._buchungen', ['buchungen' => $kommende])
                    @endif
                    @if ($fruehere->isNotEmpty())
                        <details class="mt-3">
                            <summary class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-red-800">Frühere Buchungen ({{ $fruehere->count() }})</summary>
                            @include('livewire.frontend.auth._buchungen', ['buchungen' => $fruehere])
                        </details>
                    @endif
                </section>

                <section aria-labelledby="meine-daten">
                    <h3 id="meine-daten" class="text-lg font-bold text-neutral-900">Meine Daten</h3>
                    <dl class="mt-3 divide-y divide-neutral-100 border-y border-neutral-100 text-sm">
                        @foreach (array_filter([
                            'Name' => trim($kunde->full_name),
                            'E-Mail-Adresse' => $kunde->email,
                            'Telefon' => $kunde->phone,
                            'Geburtstag' => $kunde->birthday ? \Carbon\Carbon::parse($kunde->birthday)->format('d.m.Y') : null,
                            'Anschrift' => trim(implode(', ', array_filter([$kunde->address, $kunde->address_aux, trim("{$kunde->zip} {$kunde->city}")]))),
                        ]) as $label => $wert)
                            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                                <dt class="font-medium text-neutral-900">{{ $label }}</dt>
                                <dd class="mt-1 break-words text-neutral-700 sm:col-span-2 sm:mt-0">{{ $wert }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="mb-4 mt-3 text-sm text-neutral-600">Etwas stimmt nicht mehr? Schreib uns an <a href="mailto:info@habaneando.com" class="text-red-800 underline">info@habaneando.com</a>, wir ändern es für dich.</p>
                    <livewire:frontend.auth.passwort-aendern />
                </section>
            </div>
        @else
            <div class="mt-8">
                {{-- Abomodell (docs/01-abo.md 1.5): neue Mitgliedschaft, nur mit ABO_FLOW_ENABLED --}}
                @if (config('abo.enabled'))
                    <livewire:frontend.abo.meine-mitgliedschaft />
                @endif

                @foreach ($alt as $a)
                    <section class="mb-10">
                        <h2 class="text-base font-bold text-neutral-900 sm:text-xl">Bisherige Mitgliedschaft</h2>
                        <dl class="mt-4 divide-y divide-neutral-100 border-y border-neutral-100 text-sm">
                            @foreach (array_filter([
                                'Tarif' => collect([$a->clubRate?->name, $a->clubRate?->category?->name])->filter()->implode(', '),
                                'Preis' => $a->price . ' / Monat',
                                'Mitgliedsnummer' => $a->membership_id,
                                'Status' => ['Active' => 'Aktiv', 'Paused' => 'Pausiert', 'Pending' => 'In Bearbeitung', 'Expired' => 'Beendet'][$a->status] ?? null,
                            ]) as $label => $wert)
                                <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                                    <dt class="font-medium text-neutral-900">{{ $label }}</dt>
                                    <dd class="mt-1 text-neutral-700 sm:col-span-2 sm:mt-0">{{ $wert }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <p class="mt-3 text-sm text-neutral-600">Fragen dazu oder etwas ändern? Schreib uns an <a href="mailto:info@habaneando.com" class="text-red-800 underline">info@habaneando.com</a>.</p>
                    </section>
                @endforeach

                @if (!$neu && $alt->isEmpty())
                    <div class="max-w-2xl rounded-lg border border-neutral-200 bg-white p-6">
                        <h2 class="text-xl font-bold text-neutral-900">Du hast noch keine Club-Mitgliedschaft</h2>
                        <p class="mt-2 text-neutral-700">Als Clubmitglied tanzt du jede Woche mit uns und zahlst einen festen Monatsbeitrag.</p>
                        <a href="{{ $anmeldungOffen ? route('frontend.abo.anmeldung') : route('frontend.memebrship.create') }}"
                            class="mt-5 inline-flex min-h-12 items-center rounded-lg bg-red-800 px-6 font-semibold text-white hover:bg-red-700">
                            {{ $anmeldungOffen ? 'Jetzt Mitglied werden' : 'Mehr zur Club-Mitgliedschaft' }}</a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
