@use('Illuminate\Support\Number')
@php($chip = 'inline-flex items-baseline gap-1.5 px-2 py-1 text-[13px] font-medium ring-1 ring-zinc-400 ring-inset hover:text-red-600 hover:ring-red-600 dark:hover:text-red-400')
<x-layout
    title="Laravel package directory for Rust and Go"
    description="Search every Laravel for Rust and Laravel for Go package: ports of PHP packages and packages built natively for the framework."
>
    <x-domain-move-notice class="mt-4" />

    <header class="mt-4 grid gap-x-12 border-t-12 border-black pt-6 pb-7 lg:grid-cols-[minmax(0,1fr)_minmax(0,380px)] lg:pt-8 dark:border-white">
        <h1 class="lg:col-span-2 text-[52px] leading-[.9] font-bold tracking-[-.045em] lg:text-[88px] lg:leading-[.88]">Laravel package directory</h1>
        <p class="mt-5 max-w-[680px] text-[17px]/[23px] lg:text-xl/[26px]">
            {{ number_format($libraryCount) }} packages for {{ ($language ? collect([$language]) : $languages)->map(fn ($each) => $each->framework ?? $each->name)->join(' and ') }}, including {{ number_format($nativeCount) }} built natively with no PHP original.
            Search by name, by the PHP package you use now, or by what you need.
        </p>
        <a href="{{ route('ports.index') }}" class="group mt-6 flex max-w-[680px] flex-wrap self-end lg:mt-5 items-baseline gap-x-3 gap-y-1 border-l-6 border-red-600 bg-zinc-100 px-4 py-3 text-[15px] hover:bg-zinc-200 dark:bg-zinc-900 dark:hover:bg-zinc-800" data-port-status-callout>
            <strong class="font-bold">We're still tracking ports.</strong>
            <span>
                See which Laravel PHP packages have a Rust or Go port:
                @foreach ($summaries as $summary)
                    <span class="font-bold whitespace-nowrap">{{ $summary['language']->name }} {{ $summary['percent'] }}%</span>@if (! $loop->last),@endif
                @endforeach
                of the top {{ $summaries->first()['total'] ?? 200 }} covered.
            </span>
            <span class="font-bold underline underline-offset-3 group-hover:text-red-600">Port status →</span>
        </a>
    </header>

    <form method="GET" action="{{ route('directory.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center" role="search">
        <label class="flex-1">
            <span class="sr-only">Search packages</span>
            <input type="search" name="q" value="{{ $query }}" autofocus placeholder="Try spatie/laravel-permission, pdf, or stripe…" class="h-14 w-full bg-white px-4 text-lg font-medium text-black ring-3 ring-black ring-inset placeholder:text-zinc-500 focus:ring-red-500 focus:outline-none dark:bg-zinc-950 dark:text-white dark:ring-white">
        </label>
        <x-select label="Language" name="language" class="h-14">
            <option value="">Rust and Go</option>
            @foreach ($languages as $each)
                <option value="{{ $each->key }}" @selected($language?->key === $each->key)>{{ $each->name }} only</option>
            @endforeach
        </x-select>
        @if ($capability)
            <input type="hidden" name="capability" value="{{ $capability->slug }}">
        @endif
        <button type="submit" class="flex h-14 items-center justify-center bg-black px-6 text-[15px] font-bold text-white hover:bg-zinc-700 dark:bg-white dark:text-black dark:hover:bg-zinc-200">Search</button>
    </form>

    @if ($results === null)
        <section class="mt-12" aria-labelledby="popular-heading">
            <h2 id="popular-heading" class="border-t-3 border-black pt-3 text-[28px]/[30px] font-bold tracking-tight dark:border-white">Most popular</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Rust by GitHub stars and crates.io downloads; Go by GitHub stars, since the Go module proxy doesn't publish download counts. General-purpose libraries are left out.</p>
            <div @class(['mt-4 grid gap-x-10 gap-y-6', 'md:grid-cols-2' => count($popular) > 1])>
                @foreach ($popular as $key => $options)
                    <div>
                        <h3 class="text-sm font-bold">{{ $languages->firstWhere('key', $key)->framework ?? $key }}</h3>
                        <ol class="mt-2 divide-y divide-zinc-300 border-y-2 border-black dark:divide-zinc-700 dark:border-white" data-popular="{{ $key }}">
                            @foreach ($options as $option)
                                <li class="flex items-baseline gap-3 py-2 text-sm">
                                    <span class="w-5 shrink-0 text-right text-xs text-zinc-500 tabular-nums">{{ $loop->iteration }}</span>
                                    <span class="min-w-0 flex-1">
                                        <a href="{{ $option['url'] }}" target="_blank" rel="noopener" class="font-bold [overflow-wrap:anywhere] hover:text-red-600 hover:underline">{{ $option['name'] }}</a>
                                        @if ($option['official'])
                                            <span class="ml-1 px-1 py-px text-[9px] font-bold tracking-wide uppercase ring-1 ring-black ring-inset dark:ring-white">Official</span>
                                        @elseif ($option['native'])
                                            <span class="ml-1 bg-black px-1 py-px text-[9px] font-bold tracking-wide text-white uppercase dark:bg-white dark:text-black">Native</span>
                                        @endif
                                        @if ($option['relation'] && $option['relates_to'])
                                            <span class="block text-xs text-zinc-600 dark:text-zinc-400">{{ $option['relation_label'] }} {{ $option['relation'] === 'port-of' ? 'of' : ($option['relation'] === 'plugin-of' ? 'for' : 'to') }} <span class="font-mono">{{ Str::after($option['relates_to'], 'php:') }}</span></span>
                                        @endif
                                    </span>
                                    <span class="shrink-0 text-xs whitespace-nowrap text-zinc-600 tabular-nums dark:text-zinc-400">
                                        @if (isset($option['stats']['downloads']['recent']))
                                            {{ Number::abbreviate($option['stats']['downloads']['recent']) }} downloads (90d) ·
                                        @endif
                                        ★ {{ Number::abbreviate($option['stats']['stars'] ?? 0) }}
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-12" aria-labelledby="browse-heading">
            <h2 id="browse-heading" class="border-t-3 border-black pt-3 text-[28px]/[30px] font-bold tracking-tight dark:border-white">Browse by what it does</h2>
            <div class="mt-5 grid gap-x-8 gap-y-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($areas as $area => $rows)
                    <div>
                        <h3 class="text-sm font-bold">{{ $area }}</h3>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($rows as $row)
                                <a href="{{ route('directory.index', array_filter(['capability' => $row['capability']->slug, 'language' => $language?->key])) }}" class="{{ $chip }}">
                                    {{ $row['capability']->name }}
                                    <span class="text-[11px] text-zinc-500 tabular-nums">{{ $row['count'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @else
        <div class="mt-6 flex flex-col gap-4">
            @if ($capability)
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span>Showing</span>
                    <span class="bg-black px-2 py-1 font-bold text-white dark:bg-white dark:text-black">{{ $capability->name }}</span>
                    <a href="{{ route('directory.index', array_filter(['q' => $query, 'language' => $language?->key])) }}" class="underline underline-offset-3 hover:text-red-600">clear</a>
                    <span class="text-zinc-600 dark:text-zinc-400">{{ $capability->description }}</span>
                </div>
                @foreach ($languages as $each)
                    @if (($capability->builtIn[$each->key] ?? null) && ($language === null || $language->key === $each->key))
                        <p class="flex items-start gap-3 border-l-6 border-sky-600 bg-sky-50 p-3 text-sm dark:bg-sky-950">
                            <x-status-block :status="App\Enums\PortStatus::BuiltIn" />
                            <span><strong class="font-bold">{{ $each->framework ?? $each->name }}:</strong> {{ $capability->builtIn[$each->key] }}</span>
                        </p>
                    @endif
                @endforeach
            @endif

            @if ($results['capabilities'] !== [])
                <div class="flex flex-wrap items-center gap-1.5 text-sm">
                    <span class="mr-1 font-bold">Categories:</span>
                    @foreach ($results['capabilities'] as $found)
                        <a href="{{ route('directory.index', array_filter(['capability' => $found['slug'], 'language' => $language?->key])) }}" class="{{ $chip }}">{{ $found['name'] }}</a>
                    @endforeach
                </div>
            @endif

            @foreach ($results['packages'] as $package)
                <p class="text-sm">
                    <strong class="font-mono font-bold">{{ $package['name'] }}</strong> is a PHP package:
                    @foreach ($languages as $each)
                        {{ $each->name }} <x-status-block :status="$package['statuses'][$each->key]" />
                    @endforeach
                    <a href="{{ route('ports.index', ['q' => $package['name']]) }}" class="ml-1 underline underline-offset-3 hover:text-red-600">See it on the port status page</a>
                </p>
            @endforeach
        </div>

        <p class="mt-6 border-t-3 border-black pt-3 text-sm font-medium dark:border-white" data-result-count>
            @if ($results['total'] === 0)
                No packages match. Try fewer words, or <a href="{{ route('directory.index') }}" class="underline underline-offset-3">browse by what it does</a>.
            @else
                {{ number_format($results['total']) }} {{ Str::plural('package', $results['total']) }}@if ($results['total'] > count($results['libraries'])), showing the best {{ count($results['libraries']) }}@endif. Official ports first, then direct ports, then similar packages; verified means a reviewer checked it works.
            @endif
        </p>

        @if ($results['libraries'] !== [])
            <ol class="mt-2 divide-y divide-zinc-300 border-b-3 border-black dark:divide-zinc-700 dark:border-white" data-options>
                @foreach ($results['libraries'] as $option)
                    <x-library-option :option="$option" :language="$languages->firstWhere('key', $option['language'])" />
                @endforeach
            </ol>
        @endif
    @endif
</x-layout>
