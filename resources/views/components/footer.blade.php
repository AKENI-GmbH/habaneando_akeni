<footer class="bg-white" aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">Footer</h2>
    <div class="mx-auto max-w-7xl px-6 pb-8 pt-16 sm:pt-24 lg:px-8 lg:pt-32">
        <div class="xl:grid xl:grid-cols-4 xl:gap-8">
            <div class="space-y-8 xl:col-span-1">
                <img class="h-32" src="{{ asset('images/logo.png') }}" alt="Habaneando">
                <div>
                    <p class="font-bold">Salsa Tanzschule Habaneando</p>
                    <p class="text-sm leading-6 text-neutral-600">Brunckstraße 8, 67346 Speyer</p>
                </div>
                <div class="flex space-x-6">
                    @if (config('habaneando.social.facebook'))
                        <a href="{{ config('habaneando.social.facebook') }}" target="_blank" rel="noopener" class="text-neutral-400 hover:text-neutral-500">
                            <span class="sr-only">Facebook</span>
                        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill-rule="evenodd"
                                d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"
                                clip-rule="evenodd" />
                        </svg>
                        </a>
                    @endif
                    @if (config('habaneando.social.instagram'))
                        <a href="{{ config('habaneando.social.instagram') }}" target="_blank" rel="noopener" class="text-neutral-400 hover:text-neutral-500">
                            <span class="sr-only">Instagram</span>
                        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill-rule="evenodd"
                                d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z"
                                clip-rule="evenodd" />
                        </svg>
                        </a>
                    @endif
                    @if (config('habaneando.social.whatsapp'))
                        <a data-track="whatsapp" href="{{ config('habaneando.social.whatsapp') }}" target="_blank" rel="noopener" class="text-neutral-400 hover:text-neutral-500">
                            <span class="sr-only">WhatsApp</span>
                        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20.52 3.48A11.82 11.82 0 0012.1 0C5.58 0 .27 5.31.27 11.84c0 2.09.55 4.13 1.59 5.93L.17 24l6.38-1.67a11.86 11.86 0 005.55 1.41h.01c6.53 0 11.84-5.31 11.84-11.84 0-3.16-1.23-6.13-3.43-8.42zM12.11 21.74h-.01a9.84 9.84 0 01-5.02-1.37l-.36-.22-3.79.99 1.01-3.69-.24-.38a9.82 9.82 0 01-1.5-5.23c0-5.42 4.41-9.83 9.84-9.83 2.63 0 5.1 1.03 6.96 2.89a9.78 9.78 0 012.88 6.96c0 5.42-4.41 9.83-9.77 9.83zm5.39-7.36c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.04-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.06 2.88 1.21 3.08c.15.2 2.09 3.19 5.06 4.47.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.75-.72 2-1.41.25-.69.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z" />
                        </svg>
                        </a>
                    @endif
                    @if (config('habaneando.social.youtube'))
                        <a href="{{ config('habaneando.social.youtube') }}" target="_blank" rel="noopener" class="text-neutral-400 hover:text-neutral-500">
                            <span class="sr-only">YouTube</span>
                        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill-rule="evenodd"
                                d="M19.812 5.418c.861.23 1.538.907 1.768 1.768C21.998 8.746 22 12 22 12s0 3.255-.418 4.814a2.504 2.504 0 0 1-1.768 1.768c-1.56.419-7.814.419-7.814.419s-6.255 0-7.814-.419a2.505 2.505 0 0 1-1.768-1.768C2 15.255 2 12 2 12s0-3.255.417-4.814a2.507 2.507 0 0 1 1.768-1.768C5.744 5 11.998 5 11.998 5s6.255 0 7.814.418ZM15.194 12 10 15V9l5.194 3Z"
                                clip-rule="evenodd" />
                        </svg>
                        </a>
                    @endif
                </div>
            </div>
            <div class="md:grid md:grid-cols-3 md:gap-8 xl:col-span-3">
                @foreach ($navigation as $section)
                    <div class="md:mt-0 md:w-1/4 mt-10" <h3 class="text-sm font-semibold leading-6 text-neutral-900">
                        {{ $section['label'] }}</h3>
                        <ul role="list" class="mt-6 space-y-4">
                            @foreach ($section['menu'] as $item)
                                <li></li>
                                <a href="{{ $item['link'] }}"
                                    class="{{ !empty($item['button'])
                                        ? 'inline-flex min-h-11 items-center whitespace-nowrap rounded-md bg-white px-3 py-2 text-sm font-semibold text-red-800 ring-1 ring-inset ring-red-800 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-800'
                                        : 'text-sm leading-6 text-neutral-600 hover:text-neutral-900' }}">{{ $item['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-16 border-t border-neutral-900/10 pt-8 sm:mt-20 lg:mt-24">
            <p class="text-xs leading-5 text-neutral-500">&copy; {{ now()->year }} Salsa Tanzschule Habaneando. Alle Rechte vorbehalten.</p>
        </div>
    </div>
</footer>
