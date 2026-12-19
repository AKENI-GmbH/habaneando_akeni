<div>
    @if ($gesendet)
        <div class="rounded-lg border border-green-200 bg-white p-6" role="status">
            <h3 class="text-2xl font-bold text-neutral-900">Danke, deine Anfrage ist da!</h3>
            <p class="mt-3 text-neutral-700">Wir melden uns bei dir und vereinbaren einen passenden Termin für deine Probestunde.
                @if ($email) Eine Bestätigung haben wir an <strong>{{ $email }}</strong> geschickt. @endif</p>
        </div>
    @else
        @error('formular')
            <p class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $message }}</p>
        @enderror

        <form wire:submit="absenden" class="relative space-y-4 rounded-lg border border-neutral-200 bg-white p-5" novalidate>
            <div>
                <label for="pa-name" class="block text-sm font-medium text-neutral-700">Vor- und Nachname <span class="text-red-800" aria-hidden="true">*</span></label>
                <input id="pa-name" type="text" wire:model="name" placeholder="Dein Name" autocomplete="name"
                    class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-red-800">
                @error('name') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pa-telefon" class="block text-sm font-medium text-neutral-700">Telefonnummer <span class="text-red-800" aria-hidden="true">*</span></label>
                <input id="pa-telefon" type="tel" wire:model="telefon" placeholder="z. B. 0176 12345678" autocomplete="tel"
                    class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-red-800">
                @error('telefon') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pa-email" class="block text-sm font-medium text-neutral-700">E-Mail <span class="text-neutral-500">(optional)</span></label>
                <input id="pa-email" type="email" wire:model="email" placeholder="deine@email.de" autocomplete="email"
                    class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-red-800">
                @error('email') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pa-tanzstil" class="block text-sm font-medium text-neutral-700">Gewünschter Tanzstil <span class="text-red-800" aria-hidden="true">*</span></label>
                <select id="pa-tanzstil" wire:model="tanzstil" x-on:anfrage-stil.window="$wire.tanzstil = $event.detail"
                    class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-red-800">
                    <option value="">Bitte Tanzstil wählen</option>
                    @foreach ($stile as $stil)
                        <option value="{{ $stil }}">{{ $stil }}</option>
                    @endforeach
                </select>
                @error('tanzstil') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </div>
            <fieldset>
                <legend class="text-sm font-medium text-neutral-700">Alleine oder zu zweit? <span class="text-red-800" aria-hidden="true">*</span></legend>
                <div class="mt-1 flex gap-8">
                    @foreach (['alleine' => 'Alleine', 'zuzweit' => 'Zu zweit'] as $wert => $text)
                        <label class="flex min-h-11 items-center gap-3 text-neutral-900"><input type="radio" wire:model="personen" value="{{ $wert }}"
                            class="h-5 w-5 border-neutral-400 text-red-800 focus:ring-red-800"> {{ $text }}</label>
                    @endforeach
                </div>
                @error('personen') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </fieldset>
            <div>
                <label for="pa-termin" class="block text-sm font-medium text-neutral-700">Bevorzugter Termin / Verfügbarkeit <span class="text-neutral-500">(optional)</span></label>
                <input id="pa-termin" type="text" wire:model="termin" placeholder="z. B. Di oder Do ab 19 Uhr"
                    class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-red-800">
                @error('termin') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pa-nachricht" class="block text-sm font-medium text-neutral-700">Nachricht <span class="text-neutral-500">(optional)</span></label>
                <textarea id="pa-nachricht" wire:model="nachricht" rows="3" placeholder="Deine Fragen oder Wünsche …"
                    class="mt-1 block w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-red-800"></textarea>
                @error('nachricht') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
            </div>
            <p class="text-sm text-neutral-600">Wir nutzen deine Angaben nur, um deine Anfrage zu bearbeiten. Mehr dazu in unserer
                <a href="{{ route('frontend.page', 'datenschutz') }}" target="_blank" class="text-red-800 underline">Datenschutzerklärung</a>.</p>
            <x-formularschutz />
            <button type="submit" wire:loading.attr="disabled"
                class="min-h-12 w-full rounded-lg bg-red-800 px-6 text-lg font-semibold text-white hover:bg-red-700 disabled:opacity-60">
                Probestunde anfragen
            </button>
        </form>
    @endif
</div>
