<div class="bg-neutral-50 pb-24">
    <div class="relative overflow-hidden" style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
        <div class="mx-auto max-w-3xl px-5 pb-8 pt-24 sm:px-6 lg:pt-32">
            <h1 class="text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">Vertrag widerrufen</h1>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-5 pt-8 sm:px-6">
        @if ($eingang)
            <div class="rounded-lg border border-green-200 bg-white p-6" role="status">
                <h2 class="text-2xl font-bold text-neutral-900">Dein Widerruf ist eingegangen</h2>
                <p class="mt-3 text-neutral-700">Eingang: <strong>{{ $eingang }}</strong>. Wir haben dir eine Bestätigung an <strong>{{ $email }}</strong> geschickt.</p>
            </div>
        @else
            <p class="text-neutral-700">Hier kannst du einen online geschlossenen Vertrag innerhalb der Widerrufsfrist widerrufen. Einen Grund musst du nicht nennen.
                Möchtest du deine Club-Mitgliedschaft später beenden, nutze bitte <a href="{{ route('frontend.abo.kuendigen') }}" class="text-red-600 underline">Verträge hier kündigen</a>.</p>
            <p class="mt-3 text-neutral-700">Alle Einzelheiten stehen in der <a href="{{ route('frontend.abo.widerrufsbelehrung') }}" class="text-red-800 underline">Widerrufsbelehrung</a>.
                Du kannst auch per Post oder E-Mail widerrufen: {{ config('abo.anbieter.name') }}, {{ config('abo.anbieter.anschrift') }}, {{ config('abo.anbieter.email') }}.</p>

            @error('formular')
                <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-red-100" role="alert">{{ $message }}</p>
            @enderror

            <form wire:submit="absenden" class="mt-6 space-y-4 rounded-lg border border-neutral-200 bg-white p-5" novalidate>
                <div>
                    <label for="w-name" class="block text-sm text-neutral-600">Vor- und Nachname</label>
                    <input id="w-name" type="text" wire:model="name" autocomplete="name"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-600">
                    @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="w-email" class="block text-sm text-neutral-600">E-Mail-Adresse (dorthin geht die Bestätigung)</label>
                    <input id="w-email" type="email" wire:model="email" autocomplete="email"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-600">
                    @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="w-vertrag" class="block text-sm text-neutral-600">Welchen Vertrag widerrufst du? (z. B. Club-Mitgliedschaft M-00012)</label>
                    <input id="w-vertrag" type="text" wire:model="vertrag"
                        class="mt-1 block min-h-12 w-full rounded-md border-0 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-red-600">
                    @error('vertrag') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled"
                    class="min-h-12 w-full rounded-lg bg-red-600 px-6 text-lg font-semibold text-white hover:bg-red-500 disabled:opacity-60 sm:w-auto">
                    Widerruf bestätigen
                </button>
            </form>
        @endif
    </div>
</div>
