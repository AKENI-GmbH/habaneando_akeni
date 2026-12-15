{{-- Abomodell: Anzeige, wenn die Abo-Stripe-Keys fehlen (App\Http\Middleware\AboBereit) --}}
<x-layouts.app>
    <div class="bg-neutral-50 pb-24">
        <div style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
            <div class="mx-auto max-w-3xl px-5 pb-8 pt-24 sm:px-6 lg:pt-32">
                <h1 class="text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">Online-Anmeldung</h1>
            </div>
        </div>
        <div class="mx-auto max-w-3xl px-5 pt-8 sm:px-6">
            <p class="text-lg text-neutral-800">Die Online-Anmeldung zur Club-Mitgliedschaft ist gerade nicht verfügbar.
                Bitte versuche es später noch einmal oder schreib uns an
                <a href="mailto:info@habaneando.com" class="text-red-700 underline">info@habaneando.com</a>.</p>
        </div>
    </div>
</x-layouts.app>
