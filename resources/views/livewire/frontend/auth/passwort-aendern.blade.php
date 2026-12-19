<div>
    @if ($gespeichert)
        <p class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">Dein neues Passwort ist gespeichert.</p>
    @endif

    <details class="group" @if ($errors->any()) open @endif>
        <summary class="inline-flex min-h-11 cursor-pointer list-none items-center rounded-md px-4 text-sm font-semibold text-red-800 ring-1 ring-red-200 hover:bg-red-50 [&::-webkit-details-marker]:hidden">Passwort ändern</summary>

        <form wire:submit="speichern" class="mt-4 max-w-md space-y-4" novalidate>
            <input type="text" autocomplete="username" value="{{ auth('customer')->user()?->email }}" class="hidden" readonly tabindex="-1" aria-hidden="true">
            @foreach ([['aktuell', 'Aktuelles Passwort', 'current-password'], ['password', 'Neues Passwort (mindestens 8 Zeichen)', 'new-password'], ['password_confirmation', 'Neues Passwort wiederholen', 'new-password']] as [$feld, $label, $auto])
                <div>
                    <label for="pw-{{ $feld }}" class="block text-sm text-neutral-600">{{ $label }}</label>
                    <input id="pw-{{ $feld }}" type="password" wire:model="{{ $feld }}" autocomplete="{{ $auto }}"
                        class="mt-1 block min-h-11 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-800">
                    @error($feld) <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <button type="submit" wire:loading.attr="disabled" class="min-h-11 rounded-md bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60">Neues Passwort speichern</button>
            <p class="text-sm text-neutral-600">Aktuelles Passwort vergessen? Logge dich aus und nutze auf der Anmeldeseite „Passwort vergessen“.</p>
        </form>
    </details>
</div>
