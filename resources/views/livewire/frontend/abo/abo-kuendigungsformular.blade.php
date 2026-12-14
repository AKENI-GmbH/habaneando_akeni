<div class="bg-neutral-50 pb-24">
    <div class="relative overflow-hidden" style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
        <div class="mx-auto max-w-3xl px-5 pb-8 pt-24 sm:px-6 lg:pt-32">
            <h1 class="text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">Verträge hier kündigen</h1>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-5 pt-8 sm:px-6">
        @if ($eingang)
            <div class="rounded-lg border border-green-200 bg-white p-6" role="status">
                <h2 class="text-2xl font-bold text-neutral-900">Deine Kündigung ist eingegangen</h2>
                <p class="mt-3 text-neutral-700">Eingang: <strong>{{ $eingang }}</strong>. Wir haben dir eine Eingangsbestätigung an
                    <strong>{{ $email }}</strong> geschickt. Nach der Bearbeitung bekommst du eine Bestätigung mit dem Enddatum deiner Mitgliedschaft.</p>
            </div>
        @else
            <p class="text-neutral-700">
                Hier kannst du deine Club-Mitgliedschaft bei Habaneando kündigen. Die Kündigung gilt zum nächstmöglichen Zeitpunkt.
                Hast du ein Kundenkonto? Dann kannst du auch direkt in deinem <a href="{{ route('frontend.konto') }}" class="text-red-700 underline">Konto</a>
                kündigen und siehst dort sofort dein Enddatum.
            </p>

            @error('formular')
                <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $message }}</p>
            @enderror

            <form wire:submit="absenden" class="mt-6 space-y-4 rounded-lg border border-neutral-200 bg-white p-5" novalidate>
                <div>
                    <label for="k-name" class="block text-sm text-neutral-600">Vor- und Nachname</label>
                    <input id="k-name" type="text" wire:model="name" autocomplete="name"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-700">
                    @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="k-email" class="block text-sm text-neutral-600">E-Mail-Adresse (wie bei der Anmeldung)</label>
                    <input id="k-email" type="email" wire:model="email" autocomplete="email"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-700">
                    @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="k-nummer" class="block text-sm text-neutral-600">Mitgliedsnummer <span class="text-neutral-400">(optional, z. B. M-00012)</span></label>
                    <input id="k-nummer" type="text" wire:model="nummer"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-700 sm:w-1/2">
                    @error('nummer') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="k-nachricht" class="block text-sm text-neutral-600">Nachricht <span class="text-neutral-400">(optional)</span></label>
                    <textarea id="k-nachricht" wire:model="nachricht" rows="3"
                        class="mt-1 block w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-700"></textarea>
                    @error('nachricht') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled"
                    class="min-h-12 w-full rounded-lg bg-red-700 px-6 text-lg font-semibold text-white hover:bg-red-600 disabled:opacity-60 sm:w-auto">
                    Jetzt kündigen
                </button>
            </form>
        @endif
    </div>
</div>
