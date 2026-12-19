@section('title', 'Mein Konto')

<div class="min-h-screen flex items-center justify-center mx-auto w-full max-w-132 lg:w-132">
    <div class="w-full max-w-md px-4">
        <h2 class="text-3xl font-bold leading-9 tracking-tight text-neutral-900 mb-5">Passwort festlegen</h2>

        <form wire:submit.prevent="resetPassword" class="space-y-6">

            <x-input.group for="email" label="E-Mail-Adresse" :error="$errors->first('email')">
                <x-input.text wire:model.lazy="email" required type="email" autocomplete="username" :readonly="$ausLink" />
            </x-input.group>

            <x-input.group for="password" label="Neues Passwort" :error="$errors->first('password')" helpText="Mindestens 8 Zeichen">
                <x-input.text wire:model.lazy="password" required type="password" />
            </x-input.group>

            <x-input.group for="password_confirmation" label="Neues Passwort wiederholen">
                <x-input.text wire:model.lazy="password_confirmation" required type="password" />
            </x-input.group>

            <button type="submit"
                class="flex min-h-11 w-full items-center justify-center rounded-md bg-red-800 px-3 py-1.5 text-sm font-semibold leading-6 text-white shadow-sm hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800">
                Passwort speichern
            </button>
        </form>
    </div>

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <!-- Success Message -->
    <div id="success-message" x-data="{ show: false }" x-show="show" x-init="window.addEventListener('password-reset-success', event => {
        show = true;
        document.getElementById('success-message-text').innerText = event.detail.message;
        setTimeout(() => show = false, 5000);
    });"
        class="mt-4 p-4 rounded-md bg-green-100 text-green-800 border border-green-400" style="display: none;">
        <p id="success-message-text"></p>
    </div>
</div>
