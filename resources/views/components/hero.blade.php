@props(['title', 'header', 'description' => null])

@php
    // Kategorie ohne Kopfbereich im Admin (z. B. frisch angelegt): neutrales Titelbild statt Fehlerseite
    $header ??= new \App\Models\Header(['mediaType' => 'image', 'cover' => null, 'overlay' => true, 'overlayColor' => '#000000', 'overlayOpacity' => 40, 'caption' => true, 'textColor' => '#ffffff']);
    $darkenedColor = darkenColor($header->overlayColor, 50);
@endphp

<div class="relative overflow-hidden px-6 h-40 sm:h-130 lg:px-8">
    @if ($header->mediaType == 'image')
        <img src="{{ $header->cover ? env('DO_CDN') . '/' . $header->cover : asset('images/default.jpg') }}" alt=""
            class="absolute inset-0 -z-10 h-full w-full object-cover">
    @else
        {{-- Das Video kommt von YouTube und lädt erst nach der Marketing-Zustimmung (Cookiebot).
             Bis dahin ist das Titelbild zu sehen und es geht keine Anfrage an YouTube. --}}
        @if ($header->cover)
            <img src="{{ env('DO_CDN') . '/' . $header->cover }}" alt=""
                class="absolute inset-0 -z-10 h-full w-full object-cover">
        @endif
        @if ($header->videoId)
            <div class="absolute inset-0 -z-10" wire:ignore>
                <div class="aspect-w-16 aspect-h-9"
                    data-video-nach-zustimmung="https://www.youtube-nocookie.com/embed/{{ $header->videoId }}?autoplay=1&mute=1&controls=0&loop=1&playlist={{ $header->videoId }}"></div>
            </div>
            @once
                <script data-cookieconsent="ignore">
                    (function () {
                        function abgleichen() {
                            var erlaubt = !!(window.Cookiebot && window.Cookiebot.consent && window.Cookiebot.consent.marketing);

                            document.querySelectorAll('[data-video-nach-zustimmung]').forEach(function (platz) {
                                if (!erlaubt) {
                                    platz.replaceChildren();
                                    return;
                                }
                                if (platz.querySelector('iframe')) return;

                                var video = document.createElement('iframe');
                                video.src = platz.dataset.videoNachZustimmung;
                                video.title = 'Video im Kopfbereich';
                                video.allow = 'autoplay';
                                video.referrerPolicy = 'strict-origin-when-cross-origin';
                                video.className = 'absolute inset-0 h-full w-full border-0';
                                platz.appendChild(video);
                            });
                        }

                        ['CookiebotOnConsentReady', 'CookiebotOnAccept', 'CookiebotOnDecline'].forEach(function (ereignis) {
                            window.addEventListener(ereignis, abgleichen);
                        });
                        abgleichen();
                    })();
                </script>
            @endonce
        @endif
    @endif

    @if ($header->overlay)
        @php
            $opacity = $header->overlayOpacity / 100;
        @endphp
        <div class="absolute inset-0"
            style="background: radial-gradient(circle, {{ $header->overlayColor }}, {{ $darkenedColor }}); opacity: {{ $opacity }};">
        </div>
    @else
        <div class="absolute inset-0 bg-transparent"></div>
    @endif

    @if ($header->caption)
        {{-- Handy: Titel unten, damit er nicht mit Logo und Menü zusammenstößt --}}
        <div class="absolute inset-0 flex items-end justify-center px-4 pb-4 sm:items-center sm:pb-0 z-30">
            <div class="text-center max-w-screen-md">
                <h2 class="text-3xl font-medium tracking-tight sm:text-6xl" style="color: {{ $header->textColor }}">
                    {{ $title }}</h2>
                @if ($description)
                    <p class="mt-6 text-lg leading-8 text-black bg-white/80 w-fit mx-auto px-5">{{ $description }}</p>
                @endif
            </div>
        </div>
    @endif
</div>
