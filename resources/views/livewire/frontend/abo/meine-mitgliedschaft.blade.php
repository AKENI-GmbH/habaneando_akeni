<section @class(['mb-10' => $m]) @if ($m) aria-labelledby="meine-mitgliedschaft" @endif>
    <style>[x-cloak] { display: none !important; }</style>
    @if ($m)
        <h2 id="meine-mitgliedschaft" class="text-base font-bold sm:text-xl">Meine Club-Mitgliedschaft</h2>

        @if ($meldung)
            <p class="mt-4 rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">{{ $meldung }}</p>
        @endif
        @if ($fehler && !$wahlOffen)
            <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $fehler }}</p>
        @endif

        @if ($m->status === 'cancelled' && $m->ends_at)
            <p class="mt-4 rounded-lg bg-neutral-100 p-4 text-sm text-neutral-800">
                Deine Club-Mitgliedschaft ist gekündigt. <strong>Du kannst bis {{ \App\Services\Abo\AboTermine::datum($m->ends_at) }} weiter tanzen.</strong>
                @if ($m->next_billing_at && $m->next_billing_at->lte($m->ends_at->copy()->endOfDay()))
                    Bis dahin buchen wir monatlich {{ $m->preis_euro }} ab, nächste Abbuchung: {{ \App\Services\Abo\AboTermine::datum($m->next_billing_at) }}. Danach wird nichts mehr abgebucht.
                @else
                    Es wird nichts mehr abgebucht.
                @endif
            </p>
        @endif

        @if ($brauchtFolgekurs->isNotEmpty() && !$wahlOffen)
            <div class="mt-4 rounded-lg bg-amber-50 p-4 ring-1 ring-amber-200" role="status">
                @foreach ($brauchtFolgekurs as $k)
                    <p class="font-semibold text-amber-950">Dein Kurs {{ $k->name }} endet am {{ \Carbon\Carbon::parse($k->end_date)->format('d.m.Y') }} – wähle jetzt deinen nächsten Kurs.</p>
                @endforeach
                <p class="mt-1 text-sm text-amber-900">Deine Club-Mitgliedschaft läuft weiter.</p>
                <button type="button" wire:click="oeffneWahl" class="mt-3 min-h-11 rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700">Nächsten Kurs wählen</button>
            </div>
        @endif

        <div class="mt-4 border-t border-neutral-100">
            <dl class="divide-y divide-neutral-100">
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Tarif</dt>
                    <dd class="mt-1 text-sm text-neutral-700 sm:col-span-2 sm:mt-0">{{ $m->tarif_text }} · {{ $m->preis_euro }} / Monat</dd>
                </div>
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Status</dt>
                    <dd class="mt-1 text-sm sm:col-span-2 sm:mt-0">
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                            {{ in_array($m->status, ['active', 'rolling', 'scheduled']) ? 'bg-green-100 text-green-800' : ($m->status === 'past_due' ? 'bg-red-100 text-red-800' : 'bg-neutral-100 text-neutral-700') }}">
                            {{ $m->status_text }}
                        </span>
                    </dd>
                </div>
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Mitgliedsnummer</dt>
                    <dd class="mt-1 text-sm text-neutral-700 sm:col-span-2 sm:mt-0">{{ $m->nummer }}</dd>
                </div>
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Startdatum</dt>
                    <dd class="mt-1 text-sm text-neutral-700 sm:col-span-2 sm:mt-0">{{ \App\Services\Abo\AboTermine::datum($m->start_date) }}</dd>
                </div>
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Mindestlaufzeit bis</dt>
                    <dd class="mt-1 text-sm text-neutral-700 sm:col-span-2 sm:mt-0">{{ \App\Services\Abo\AboTermine::datum($m->min_term_end) }}</dd>
                </div>
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Nächste Abbuchung</dt>
                    <dd class="mt-1 text-sm text-neutral-700 sm:col-span-2 sm:mt-0">
                        {{ $m->next_billing_at ? \App\Services\Abo\AboTermine::datum($m->next_billing_at) . ' · ' . $m->preis_euro : '–' }}
                    </dd>
                </div>
                @if ($m->ends_at)
                    <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                        <dt class="text-sm font-medium text-neutral-900">Endet am</dt>
                        <dd class="mt-1 text-sm font-semibold text-neutral-900 sm:col-span-2 sm:mt-0">{{ \App\Services\Abo\AboTermine::datum($m->ends_at) }}</dd>
                    </div>
                @endif
                <div class="px-4 py-4 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                    <dt class="text-sm font-medium text-neutral-900">Meine Kurse</dt>
                    <dd class="mt-1 text-sm text-neutral-700 sm:col-span-2 sm:mt-0">
                        @if ($kannWaehlen)
                            <p class="mb-3 font-medium text-neutral-900">
                                {{ $limit === null ? $belegt . ($belegt === 1 ? ' Kurs' : ' Kurse') . ' belegt, dein Tarif enthält alle Kurse' : "{$belegt} von {$limit} " . ($limit === 1 ? 'Kurs' : 'Kursen') . ' belegt' }}
                            </p>
                        @endif
                        <ul class="space-y-4">
                            @foreach ($kurse as $k)
                                <li wire:key="kurs-{{ $k['id'] }}">
                                    <strong>{{ $k['name'] }}</strong>
                                    <span @class([
                                        'ml-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold',
                                        'bg-green-100 text-green-800' => $k['status'] === 'laeuft',
                                        'bg-blue-100 text-blue-800' => $k['status'] === 'startet',
                                        'bg-amber-100 text-amber-900' => $k['status'] === 'endet_bald',
                                        'bg-neutral-100 text-neutral-700' => $k['status'] === 'beendet',
                                    ])>{{ ['laeuft' => 'läuft', 'startet' => 'startet bald', 'endet_bald' => 'endet bald', 'beendet' => 'beendet'][$k['status']] }}</span>
                                    <br>{{ $k['termin'] }}
                                    <br>{{ $k['zeitraum'] }}
                                    @if ($kannWaehlen && $k['status'] === 'startet')
                                        <br><button type="button" wire:click="oeffneWahl({{ $k['id'] }})" class="min-h-11 font-semibold text-red-800 underline">Kurs tauschen</button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($kannWaehlen && !$wahlOffen)
                            <button type="button" wire:click="oeffneWahl" class="mt-4 min-h-11 rounded-md px-4 text-sm font-semibold text-red-800 ring-1 ring-red-200 hover:bg-red-50">
                                {{ $limit === null || $belegt < $limit ? 'Weiteren Kurs wählen' : 'Nächsten Kurs wählen' }}
                            </button>
                        @endif

                        @if ($wahlOffen && $kannWaehlen)
                            <form wire:submit="kursWaehlen" class="mt-4 rounded-lg border border-neutral-200 bg-white p-4">
                                <label for="neuer-kurs" class="block font-semibold text-neutral-900">{{ $stattName ? "{$stattName} tauschen gegen" : 'Deinen nächsten Kurs wählen' }}</label>
                                <select id="neuer-kurs" wire:model.live="neuerKurs"
                                    class="mt-2 block min-h-12 w-full rounded-md border-0 text-base ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-800">
                                    <option value="">Kurs und Termin wählen</option>
                                    @foreach ($optionen->groupBy(fn ($o) => $o['folge'] ? 'Passt als Nächstes' : $o['gruppe'])->sortKeysUsing(fn ($a, $b) => [$a !== 'Passt als Nächstes', $a] <=> [$b !== 'Passt als Nächstes', $b]) as $gruppe => $liste)
                                        <optgroup label="{{ $gruppe }}">
                                            @foreach ($liste as $o)
                                                <option value="{{ $o['kurs']->id }}" @disabled($o['gesperrt'])>{{ $o['kurs']->name }}, {{ \App\Services\Abo\AboKurse::terminText($o['kurs']) }}{{ $o['gesperrt'] ? " ({$o['gesperrt']})" : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>

                                @if ($rolleNoetig)
                                    <fieldset class="mt-3">
                                        <legend class="text-sm text-neutral-600">Im Paarkurs tanze ich als</legend>
                                        <div class="mt-1 flex gap-3">
                                            @foreach (['frau' => 'Frau', 'mann' => 'Mann'] as $wert => $label)
                                                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-4 ring-1 ring-inset ring-neutral-300 has-[:checked]:bg-red-50 has-[:checked]:ring-red-800">
                                                    <input type="radio" wire:model="tanzrolle" value="{{ $wert }}" class="h-5 w-5 border-neutral-400 text-red-800 focus:ring-red-800">
                                                    <span class="font-semibold text-neutral-900">{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endif

                                @if ($fehler)
                                    <p class="mt-3 text-sm font-medium text-red-800" role="alert">{{ $fehler }}</p>
                                @endif
                                <p class="mt-3 text-sm text-neutral-600">Dein Beitrag bleibt gleich. Bis zum Kursbeginn kannst du den Kurs noch tauschen.</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <button type="submit" wire:loading.attr="disabled" class="min-h-11 rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60">{{ $stattName ? 'Kurs tauschen' : 'Kurs wählen' }}</button>
                                    <button type="button" wire:click="schliesseWahl" class="min-h-11 rounded-md px-4 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-300 hover:bg-neutral-50">Abbrechen</button>
                                </div>
                            </form>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        @if ($upgrade)
            <div x-data="{ offen: false }" class="mt-4" wire:key="upgrade-{{ $upgrade['umfang'] }}">
                <button type="button" x-on:click="offen = true"
                    class="min-h-11 rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700">
                    Upgrade auf „{{ config('abo.umfaenge')[$upgrade['umfang']]['kurz'] }}“
                </button>

                <div x-show="offen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                    role="dialog" aria-modal="true" aria-labelledby="upgrade-titel" x-on:keydown.escape.window="offen = false">
                    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl" x-on:click.outside="offen = false">
                        <h3 id="upgrade-titel" class="text-lg font-bold text-neutral-900">Upgrade auf „{{ config('abo.umfaenge')[$upgrade['umfang']]['kurz'] }}“</h3>
                        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm text-neutral-800">
                            <dt>Bisher</dt><dd>{{ $m->preis_euro }} / Monat</dd>
                            <dt>Neu</dt><dd class="font-semibold">{{ $upgrade['preis'] }} / Monat, ab der Abbuchung am {{ $upgrade['gilt_ab'] }}</dd>
                            <dt>Mindestlaufzeit</dt><dd>bleibt bis {{ \App\Services\Abo\AboTermine::datum($m->min_term_end) }}</dd>
                        </dl>
                        <p class="mt-3 text-sm text-neutral-700">Für den laufenden Monat wird nichts nachberechnet. Weitere Kurse kannst du sofort wählen.</p>
                        <div class="mt-6 flex flex-col gap-2 sm:flex-row-reverse">
                            <button type="button" wire:click="hochstufen('{{ $upgrade['umfang'] }}')" x-on:click="offen = false" wire:loading.attr="disabled"
                                class="min-h-11 rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60">
                                Zahlungspflichtig upgraden
                            </button>
                            <button type="button" x-on:click="offen = false"
                                class="min-h-11 rounded-md px-4 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-300 hover:bg-neutral-50">
                                Abbrechen
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($kuendigungsEnde)
            <div x-data="{ offen: false }" class="mt-4">
                <button type="button" x-on:click="offen = true"
                    class="min-h-11 rounded-md px-4 text-sm font-semibold text-red-800 ring-1 ring-red-200 hover:bg-red-50">
                    Abo kündigen
                </button>

                <div x-show="offen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                    role="dialog" aria-modal="true" aria-labelledby="kuendigen-titel" x-on:keydown.escape.window="offen = false">
                    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl" x-on:click.outside="offen = false">
                        <h3 id="kuendigen-titel" class="text-lg font-bold text-neutral-900">Club-Mitgliedschaft wirklich kündigen?</h3>
                        <p class="mt-3 text-sm text-neutral-700">
                            Wenn du jetzt kündigst, endet deine Club-Mitgliedschaft am <strong>{{ $kuendigungsEnde }}</strong>.
                            Bis dahin kannst du weiter zu deinen Kursen kommen; danach wird nichts mehr abgebucht.
                        </p>
                        <div class="mt-6 flex flex-col gap-2 sm:flex-row-reverse">
                            <button type="button" wire:click="kuendigen" x-on:click="offen = false" wire:loading.attr="disabled"
                                class="min-h-11 rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60">
                                Jetzt kündigen
                            </button>
                            <button type="button" x-on:click="offen = false"
                                class="min-h-11 rounded-md px-4 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-300 hover:bg-neutral-50">
                                Abbrechen
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($widerrufBis)
            <div class="mt-4">
                <a href="{{ route('frontend.abo.widerruf') }}" class="inline-flex min-h-11 items-center rounded-md px-4 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-300 hover:bg-neutral-50">Vertrag widerrufen</a>
                <p class="mt-2 text-sm text-neutral-600">Du kannst deinen Vertrag noch bis {{ $widerrufBis }} widerrufen.
                    <a href="{{ route('frontend.abo.widerrufsbelehrung') }}" class="text-red-800 underline">Widerrufsbelehrung</a></p>
            </div>
        @endif

        <p class="mt-4 text-xs text-neutral-500">
            Kündigen geht auch ohne Login über <a href="{{ route('frontend.abo.kuendigen') }}" class="underline">Verträge hier kündigen</a>
            oder per E-Mail an info@habaneando.com.
        </p>
    @endif
</section>
