<x-layout
    :title="'Laravel for '.$language->name.' packages by capability'"
    :description="'Every Laravel for '.$language->name.' package we know of, grouped by what it does: ports of PHP packages, similar packages and native ones.'"
>
    <header class="grid gap-7 border-t-12 border-black pt-6 pb-9 mt-4 lg:grid-cols-12 lg:items-end lg:gap-x-6 lg:pt-8 lg:pb-10 dark:border-white">
        <div class="flex flex-col gap-5 lg:col-span-9 lg:gap-7">
            <h1 class="text-[52px] leading-[.9] font-bold tracking-[-.045em] lg:text-[88px] lg:leading-[.88]">What exists for {{ $language->framework ?? $language->name }}</h1>
            <p class="max-w-[640px] text-[17px]/[23px] lg:text-xl/[26px]">
                Building in {{ $language->name }}? Pick a need to see every package for it: ports of PHP packages, similar packages, and {{ $nativeCount }} native ones with no PHP original. {{ $libraryCount }} {{ $language->name }} packages in all.
            </p>
        </div>
        <div class="lg:col-span-3 lg:justify-self-end">
            <x-language-switch :languages="$languages" :current="$language" route="capabilities.index" />
        </div>
    </header>

    <div class="grid gap-x-6 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($areas as $area => $rows)
            <section class="border-t-3 border-black pt-3 dark:border-white" aria-labelledby="area-{{ Str::slug($area) }}">
                <h2 id="area-{{ Str::slug($area) }}" class="text-xl font-bold tracking-tight">{{ $area }}</h2>
                <ul class="mt-2 divide-y divide-zinc-300 dark:divide-zinc-700">
                    @foreach ($rows as $row)
                        <li>
                            <a href="{{ route('capabilities.show', ['slug' => $row['capability']->slug, 'language' => $language->key]) }}" class="group flex items-baseline justify-between gap-3 py-2 hover:text-red-600 dark:hover:text-red-400">
                                <span class="font-medium group-hover:underline">{{ $row['capability']->name }}</span>
                                <span class="shrink-0 text-xs text-zinc-600 tabular-nums dark:text-zinc-400">
                                    @if ($row['built_in'])
                                        <span class="mr-1 bg-sky-600 px-1.5 py-0.5 font-bold text-white">Built in</span>
                                    @endif
                                    @if ($row['libraries'] > 0)
                                        {{ $row['libraries'] }} {{ Str::plural('package', $row['libraries']) }}
                                    @elseif (! $row['built_in'])
                                        <span class="text-rose-600 dark:text-rose-400">None yet</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layout>
