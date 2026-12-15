<div class="bg-neutral-50 pb-24">
    <div class="relative overflow-hidden" style="background: radial-gradient(circle at 70% 40%, #b50314, #270001);">
        <div class="mx-auto max-w-3xl px-5 pb-8 pt-24 sm:px-6 lg:pt-32">
            <h1 class="text-3xl font-bold leading-tight text-white drop-shadow sm:text-5xl">Widerrufsbelehrung</h1>
        </div>
    </div>

    <div class="mx-auto max-w-3xl space-y-6 px-5 pt-8 sm:px-6">
        <p class="text-neutral-700">Diese Belehrung gilt für deine online abgeschlossene Club-Mitgliedschaft.</p>

        <section class="rounded-lg border border-neutral-200 bg-white p-5 leading-relaxed text-neutral-700 [&_a]:break-words [&_a]:text-red-800 [&_a]:underline [&_h3]:mt-5 [&_h3]:font-semibold [&_h3]:text-neutral-900 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5">
            <h2 class="text-xl font-bold text-neutral-900">Widerrufsbelehrung</h2>
            @include('partials.widerruf.belehrung')
        </section>

        <section id="formular" class="rounded-lg border border-neutral-200 bg-white p-5 leading-relaxed text-neutral-700 [&_a]:break-words [&_a]:text-red-800 [&_a]:underline [&_h3]:mt-5 [&_h3]:font-semibold [&_h3]:text-neutral-900 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5">
            <h2 class="text-xl font-bold text-neutral-900">Muster-Widerrufsformular</h2>
            @include('partials.widerruf.formular')
        </section>

        <a href="{{ route('frontend.abo.widerruf') }}" class="inline-flex min-h-12 items-center rounded-lg bg-red-800 px-6 font-semibold text-white hover:bg-red-700">Vertrag online widerrufen</a>
    </div>
</div>
