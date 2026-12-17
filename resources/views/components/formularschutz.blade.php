@props(['fangfeld' => true])
{{-- Gehört in jedes Formular mit App\Traits\Formularschutz. Muss schon beim ersten Laden der Seite da sein (Script). --}}
<div>
    @if ($fangfeld)
        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
            <label>Bitte leer lassen <input type="text" wire:model="webseite" tabindex="-1" autocomplete="off"></label>
        </div>
    @endif

    @if (config('services.recaptcha.site_key'))
        <p class="text-xs leading-5 text-neutral-500">Mit Marketing-Zustimmung schützt Google reCAPTCHA dieses Formular vor Spam. Mehr dazu in unserer
            <a href="{{ route('frontend.page', 'datenschutz') }}" target="_blank" class="underline">Datenschutzerklärung</a>.</p>
        @once
            {{-- Das Google-Abzeichen darf ausgeblendet werden, weil der Hinweis am Formular steht. --}}
            <style>.grecaptcha-badge { visibility: hidden; }</style>
            <script data-cookieconsent="ignore">
                (function () {
                    var key = @json(config('services.recaptcha.site_key')), token = '', geladen = false;

                    function erlaubt() {
                        return !!(window.Cookiebot && window.Cookiebot.consent && window.Cookiebot.consent.marketing);
                    }
                    function holen() {
                        if (!erlaubt()) { token = ''; return; }
                        if (!window.grecaptcha || !window.grecaptcha.execute) return;
                        window.grecaptcha.execute(key, { action: 'formular' }).then(function (t) { token = t; }, function () { token = ''; });
                    }
                    function laden() {
                        if (!erlaubt()) { token = ''; return; }
                        if (geladen) { holen(); return; }
                        geladen = true;
                        var s = document.createElement('script');
                        s.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(key);
                        s.async = true;
                        s.onload = function () { window.grecaptcha.ready(holen); };
                        document.head.appendChild(s);
                        setInterval(holen, 100000); // ein Token gilt zwei Minuten
                    }

                    ['CookiebotOnConsentReady', 'CookiebotOnAccept', 'CookiebotOnDecline'].forEach(function (e) { window.addEventListener(e, laden); });
                    window.addEventListener('recaptcha-neu', holen);
                    document.addEventListener('livewire:init', function () {
                        window.Livewire.hook('request', function (anfrage) {
                            if (token) anfrage.options.headers['X-Recaptcha-Token'] = token;
                        });
                    });
                    laden();
                })();
            </script>
        @endonce
    @endif
</div>
