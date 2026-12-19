<ul class="mt-3 divide-y divide-neutral-100 border-y border-neutral-100">
    @foreach ($buchungen as $b)
        <li class="py-3 text-sm text-neutral-700">
            <strong class="text-neutral-900">{{ $b['name'] }}</strong>
            <span class="ml-1 whitespace-nowrap rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-700">{{ $b['art'] }}</span>
            <br>{{ $b['termin'] }}
            @if ($b['zeitraum'])<br>{{ $b['zeitraum'] }}@endif
        </li>
    @endforeach
</ul>
