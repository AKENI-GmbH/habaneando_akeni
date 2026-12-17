@section('title', 'Mein Konto')

<div class="min-h-screen flex items-center justify-center mx-auto w-full max-w-96 lg:w-136">
    <div class="w-full">
        <h2 class="mb-5 text-3xl font-bold leading-9 tracking-tight text-neutral-900">Mein Konto</h2>

        @if (session()->has('success'))
            <p class="mb-5 rounded-md bg-green-50 p-4 text-sm font-medium text-green-800" role="status">{{ session('success') }}</p>
        @endif

        @if (session()->has('error'))
            <p class="mb-5 rounded-md bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">{{ session('error') }}</p>
        @endif

        <form wire:submit.prevent="login" class="space-y-6">
            <x-input.group for="email" label="E-Mail-Adresse" :error="$errors->first('email')">
                <x-input.text wire:model.lazy="email" required type="email" />
            </x-input.group>

            <x-input.group for="password" label="Passwort" :error="$errors->first('password')">
                <x-input.text wire:model.lazy="password" required type="password" />
            </x-input.group>


            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="remember-me" name="remember-me" type="checkbox" wire:model="merken"
                        class="h-4 w-4 rounded border-neutral-300 text-red-800 focus:ring-red-800">
                    <label for="remember-me" class="ml-3 block text-sm leading-6 text-neutral-700">Angemeldet bleiben</label>
                </div>

                <div class="text-sm leading-6 ml-2">
                    <a href="{{route('password.request')}}" class="font-medium text-black hover:text-red-700">Passwort vergessen?</a>
                </div>
            </div>

            <x-formularschutz :fangfeld="false" />

            <div>
                <button type="submit"
                    class="flex min-h-11 w-full items-center justify-center rounded-md bg-red-800 px-3 py-1.5 text-sm font-semibold leading-6 text-white shadow-sm hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800">Einloggen</button>
            </div>
        </form>

        <p class="mt-10 text-center text-sm text-neutral-500">
            Noch kein Konto?
            <a href="{{ route('frontend.register') }}"
                class="font-semibold leading-6 text-red-800 hover:text-red-700">Konto erstellen</a>
        </p>
    </div>
</div>
