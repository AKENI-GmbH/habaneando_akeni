<div>
    <x-hero :title="$category->name" :description="$category->description" :header="$category->header" />

    <x-container>
        @if (!$category->subcategories->contains(fn ($u) => $u->courses->contains(fn ($k) => $u->is_club || $k->start_date > now()->subDays(3))))
            <div class="my-10 rounded-xl bg-neutral-100 p-6 text-center">
                <h1 class="text-2xl font-bold text-neutral-900">Termine folgen</h1>
                <p class="mt-2 text-neutral-700">Für {{ $category->name }} stehen gerade keine Kurse fest. Schreib uns, wenn du Interesse hast.</p>
                <a href="{{ route('frontend.kontakt') }}" class="mt-4 inline-flex min-h-12 items-center rounded-lg bg-red-800 px-6 font-semibold text-white hover:bg-red-700">Kontakt aufnehmen</a>
            </div>
        @endif
        @foreach ($category->subcategories->sortBy('sort_index') as $subcategory)
            @php $kurse = $subcategory->courses->sortBy('start_date')->filter(fn ($k) => $subcategory->is_club || $k->start_date > now()->subDays(3)); @endphp
            @if ($kurse->isNotEmpty())
                <div class="my-10 border-b-1 border-b-neutral-300 pb-10">
                    <div class="sm:flex sm:items-center">
                        <div class="sm:flex-auto">
                            <h1 class="text-xl font-semibold text-neutral-600">{{ $subcategory->level }}</h1>
                            @if ($subcategory->description)
                                <p class="mt-2 text-base text-neutral-700">{!! $subcategory->description !!}</p>
                            @endif
                        </div>
                    </div>
                    <div class="mt-4 flow-root">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-neutral-300 table-alternate">
                                <thead>
                                    <tr class="bg-red-800 text-white">
                                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left font-bold">Tanzkurs
                                        </th>
                                        {{-- <th scope="col" class="px-3 py-3.5 text-left font-bold">Ort</th> --}}
                                        <th scope="col" class="hidden px-3 py-3.5 text-left font-bold sm:table-cell">Kursbeginn</th>
                                        <th scope="col" class="hidden px-3 py-3.5 text-left font-bold sm:table-cell">Uhrzeit</th>
                                        {{-- <th scope="col" class="px-3 py-3.5 text-left font-bold">Ort</th> --}}
                                        <th scope="col" class="py-3.5 pl-3 pr-4"> </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200 bg-white">
                                    @foreach ($kurse as $course)
                                            <tr>
                                                <td
                                                    class="py-4 pl-4 pr-3 text-base font-medium text-neutral-900">
                                                    <a href="{{ route('frontend.course.show', $course) }}"
                                                        class="text-black hover:text-red-700 hover:decoration-transparent">{{ $course->name }}</a>
                                                    {{-- Handy: Beginn und Uhrzeit unter dem Namen, damit „Anmelden“ sichtbar bleibt --}}
                                                    <span class="mt-1 block text-sm font-normal text-neutral-600 sm:hidden">
                                                        {{ $course->endless ? \Carbon\Carbon::parse($course->start_date)->isoFormat('dd') . '. Fortlaufender' : \Carbon\Carbon::parse($course->start_date)->isoFormat('dd D. MMM YYYY') }}<br>{{ $course->schedule_time_from }} bis {{ $course->schedule_time_to }} Uhr
                                                    </span>
                                                </td>

                                                <td class="hidden whitespace-nowrap px-3 py-4 text-base text-neutral-500 sm:table-cell">
                                                    @if ($course->endless)
                                                        {{ \Carbon\Carbon::parse($course->start_date)->isoFormat('dd') }}.
                                                        Fortlaufender
                                                    @else
                                                        {{ \Carbon\Carbon::parse($course->start_date)->isoFormat('dd D. MMM YYYY') }}
                                                    @endif
                                                </td>
                                                <td class="hidden whitespace-nowrap px-3 py-4 text-base text-neutral-500 sm:table-cell">
                                                    {{ $course->schedule_time_from }} bis
                                                    {{ $course->schedule_time_to }} Uhr</td>
                                                {{-- <td class="whitespace-nowrap px-3 py-4 text-base text-neutral-500">
                                                    {{ $course->location->city }}</td> --}}
                                                <td
                                                    class="whitespace-nowrap py-4 pl-3 pr-4 text-right text-base font-medium">
                                                    <a href="{{ route('frontend.course.show', $course) }}"
                                                        class="inline-flex min-h-11 items-center font-semibold text-red-800 underline underline-offset-4 hover:text-red-700">Anmelden</a>
                                                </td>
                                            </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </x-container>
</div>
