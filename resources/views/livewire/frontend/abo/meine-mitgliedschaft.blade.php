<section @class(['mb-10' => $m]) @if ($m) aria-labelledby="meine-mitgliedschaft" @endif>
    <style>[x-cloak] { display: none !important; }</style>
    @if ($m)
        <h2 id="meine-mitgliedschaft" class="text-base font-bold sm:text-xl">Meine Club-Mitgliedschaft</h2>

        @if ($meldung)
            <p class="mt-4 rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">{{ $meldung }}</p>
        @endif
        @if ($fehler)
            <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $fehler }}</p>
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
                        <ul class="space-y-2">
                            @foreach ($kurse as $k)
                                <li><strong>{{ $k['name'] }}</strong><br>{{ $k['termin'] }}</li>
                            @endforeach
                        </ul>
                    </dd>
                </div>
            </dl>
        </div>

        @if ($kuendigungsEnde)
            <div x-data="{ offen: false }" class="mt-4">
                <button type="button" x-on:click="offen = true"
                    class="min-h-11 rounded-md px-4 text-sm font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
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
                                class="min-h-11 rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-600 disabled:opacity-60">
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

        <p class="mt-4 text-xs text-neutral-500">
            Kündigen geht auch ohne Login über <a href="{{ route('frontend.abo.kuendigen') }}" class="underline">Verträge hier kündigen</a>
            oder per E-Mail an info@habaneando.com.
        </p>
    @endif
</section>
