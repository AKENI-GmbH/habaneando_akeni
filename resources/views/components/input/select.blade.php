@props([
    'placeholder' => null,
    'trailingAddOn' => null,
])

<div class="flex">
    <select
        {{ $attributes->merge(['class' => 'form-select block min-h-11 w-full rounded-md border-0 py-1.5 shadow-sm ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-inset focus:ring-red-800 sm:text-sm sm:leading-6' . ($trailingAddOn ? ' rounded-r-none' : '')]) }}>
        @if ($placeholder)
            <option disabled value="">{{ $placeholder }}</option>
        @endif

        {{ $slot }}
    </select>

    @if ($trailingAddOn)
        {{ $trailingAddOn }}
    @endif
</div>
