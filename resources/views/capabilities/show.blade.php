@use('Illuminate\Support\Number')
@php($badge = 'px-1 py-px text-[9px] font-bold tracking-wide uppercase ring-1 ring-inset')
<x-layout
    :title="$capability['name'].' for '.($language->framework ?? $language->name)"
    :description="$capability['description']"
>
    <header class="mt-4 grid gap-6 border-t-12 border-black pt-6 pb-8 lg:grid-cols-12 lg:items-end lg:gap-x-6 lg:pt-8 dark:border-white">
        <div class="flex flex-col gap-4 lg:col-span-9">
            <a href="{{ route('capabilities.index', ['language' => $language->key]) }}" class="self-start text-[13px] font-bold underline underline-offset-3 hover:text-red-600 dark:hover:text-red-400">← {{ $capability['area'] }}</a>
            <h1 class="text-[44px] leading-[.9] font-bold tracking-[-.04em] lg:text-[72px]">{{ $capability['name'] }}</h1>
            <p class="max-w-[640px] text-[17px]/[23px] lg:text-xl/[26px]">{{ $capability['description'] }}</p>
        </div>
        <div class="lg:col-span-3 lg:justify-self-end">
            <x-language-switch :languages="$languages" :current="$language" route="capabilities.show" :parameters="['slug' => $capability['slug']]" />
        </div>
    </header>

    @if (((array) $capability['built_in'])[$language->key] ?? null)
        <p class="mb-8 flex items-start gap-3 border-l-6 border-sky-600 bg-sky-50 p-4 text-[15px] dark:bg-sky-950">
            <x-status-block :status="App\Enums\PortStatus::BuiltIn" />
            <span>{{ ((array) $capability['built_in'])[$language->key] }}</span>
        </p>
    @endif

    <section aria-labelledby="options-heading">
        <h2 id="options-heading" class="border-t-3 border-black pt-3 text-[28px]/[30px] font-bold tracking-tight dark:border-white">{{ $language->name }} packages</h2>
        <p class="mt-2 max-w-[640px] text-sm/[19px] text-zinc-700 dark:text-zinc-300">
            Best match first: official ports, then direct ports, then similar packages. Verified means a reviewer checked it works; everything else is as described by its author.
        </p>

        @if ($options === [])
            <p class="mt-6 text-[15px]">No {{ $language->name }} package for this yet.
                <a href="{{ config('ports.repository_url') }}/blob/{{ config('ports.repository_branch') }}/CONTRIBUTING.md#adding-a-library" class="font-bold underline underline-offset-3 hover:text-red-600" target="_blank" rel="noopener">Know of one?</a>
            </p>
        @else
            <ol class="mt-5 divide-y divide-zinc-300 border-y-3 border-black dark:divide-zinc-700 dark:border-white" data-options>
                @foreach ($options as $option)
                    <li class="grid gap-x-6 gap-y-2 py-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,4fr)]" data-option="{{ $option['ref'] }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <a href="{{ $option['url'] }}" target="_blank" rel="noopener" class="text-base font-bold [overflow-wrap:anywhere] hover:text-red-600 hover:underline dark:hover:text-red-400">{{ $option['name'] }} <span aria-hidden="true">↗</span></a>
                                @if ($option['status'] === 'in-progress')
                                    <x-status-block :status="App\Enums\PortStatus::InProgress" />
                                @endif
                                @if ($option['official'])
                                    <span class="{{ $badge }} ring-black dark:ring-white" title="Made by the PHP package's original author">Official</span>
                                @endif
                                @if ($option['native'])
                                    <span class="{{ $badge }} bg-black text-white ring-black dark:bg-white dark:text-black" title="Built for the framework, not a port of a PHP package">Native</span>
                                @endif
                                @if ($option['verified'] !== [])
                                    <span class="{{ $badge }} bg-emerald-600 text-white ring-emerald-600" title="Checked by {{ collect($option['verified'])->pluck('by')->join(', ') }}">Verified</span>
                                @endif
                                @if ($option['general_purpose'])
                                    <span class="{{ $badge }} text-zinc-600 ring-zinc-400 dark:text-zinc-400" title="Not built for Laravel">General-purpose</span>
                                @endif
                            </div>
                            @if ($option['relation'] && $option['relates_to'])
                                <p class="mt-1 text-sm text-zinc-700 dark:text-zinc-300">
                                    {{ $option['relation_label'] }}
                                    @if (str_starts_with($option['relates_to'], 'php:'))
                                        {{ $option['relation'] === 'port-of' ? 'of' : ($option['relation'] === 'plugin-of' ? 'for' : 'to') }}
                                        <a href="https://packagist.org/packages/{{ Str::after($option['relates_to'], 'php:') }}" target="_blank" rel="noopener" class="font-mono text-xs font-bold hover:text-red-600 hover:underline">{{ Str::after($option['relates_to'], 'php:') }}</a>
                                    @endif
                                </p>
                            @endif
                            @if ($option['wire_compatible'])
                                <p class="mt-1 text-sm"><strong class="font-bold">Wire-compatible:</strong> {{ $option['wire_compatible'] }}</p>
                            @endif
                        </div>

                        <dl class="flex flex-wrap content-start gap-x-4 gap-y-1 text-xs text-zinc-600 tabular-nums lg:justify-end dark:text-zinc-400">
                            @if ($option['stats']['framework_version'] ?? null)
                                <div><dt class="inline">{{ $language->framework ?? 'Framework' }}</dt> <dd class="inline font-bold text-black dark:text-white">{{ $option['stats']['framework_version'] }}</dd>
                                    @if (($option['framework']['supports_latest'] ?? null) === true)
                                        <dd class="inline font-bold text-emerald-700 dark:text-emerald-400" title="Its requirement includes the latest release, {{ $option['framework']['latest'] }}">✓ latest</dd>
                                    @elseif (($option['framework']['supports_latest'] ?? null) === false)
                                        <dd class="inline font-bold text-rose-600 dark:text-rose-400" title="The latest release is {{ $option['framework']['latest'] }}">{{ $option['framework']['releases_behind'] ? $option['framework']['releases_behind'].' releases behind' : 'behind' }} {{ $option['framework']['latest'] }}</dd>
                                    @endif
                                </div>
                            @endif
                            @if ($option['stats']['latest_release'] ?? null)
                                <div><dt class="inline">Release</dt> <dd class="inline font-bold text-black dark:text-white">{{ $option['stats']['latest_release']['tag'] }}</dd>@if ($option['stats']['latest_release']['published_at']) <dd class="inline">{{ Illuminate\Support\Carbon::parse($option['stats']['latest_release']['published_at'])->diffForHumans() }}</dd>@endif</div>
                            @elseif (isset($option['stats']['pushed_at']))
                                <div><dt class="inline">No release · last push</dt> <dd class="inline">{{ Illuminate\Support\Carbon::parse($option['stats']['pushed_at'])->diffForHumans() }}</dd></div>
                            @endif
                            @if ($option['stats']['downloads'] ?? null)
                                <div><dt class="sr-only">Recent crates.io downloads</dt><dd>{{ Number::abbreviate($option['stats']['downloads']['recent'], maxPrecision: 1) }} downloads (90d)</dd></div>
                            @endif
                            @if (isset($option['stats']['stars']))
                                <div><dt class="sr-only">GitHub stars</dt><dd>★ {{ Number::abbreviate($option['stats']['stars'], maxPrecision: 1) }}</dd></div>
                            @endif
                            @if ($option['stats']['archived'] ?? false)
                                <div class="font-bold text-rose-600">Archived</div>
                            @endif
                            @if ($option['parity'])
                                <div class="basis-full lg:text-right">
                                    <a href="{{ $option['parity']['url'] }}" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-red-600" title="From the port's parity.toml">Parity</a>:
                                    {{ $option['parity']['covered'] }} of {{ $option['parity']['abilities'] }} abilities covered, {{ $option['parity']['diverged'] }} diverged, {{ $option['parity']['planned'] }} planned
                                </div>
                            @endif
                            @if ($option['burst_flagged'])
                                <div class="basis-full text-amber-700 lg:text-right dark:text-amber-400">{{ $option['owner'] }} created {{ $option['owner_burst'] }} libraries within a few days of this one</div>
                            @endif
                        </dl>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($capability['php_packages'] !== [])
        <section class="mt-12" aria-labelledby="php-heading">
            <h2 id="php-heading" class="border-t-3 border-black pt-3 text-[28px]/[30px] font-bold tracking-tight dark:border-white">PHP packages for this</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="text-xs font-bold">
                    <tr class="border-b border-black dark:border-white">
                        <th scope="col" class="py-2 pr-4">Package</th>
                        <th scope="col" class="py-2 pr-4 text-right">Downloads /mo</th>
                        <th scope="col" class="py-2">{{ $language->name }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-300 dark:divide-zinc-700">
                    @foreach ($capability['php_packages'] as $package)
                        <tr>
                            <td class="py-2.5 pr-4">
                                <a href="{{ route('ports.index', ['q' => $package['name']]) }}" class="font-bold hover:text-red-600 hover:underline">{{ $package['name'] }}</a>
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $package['description'] }}</p>
                            </td>
                            <td class="py-2.5 pr-4 text-right tabular-nums">{{ Number::abbreviate($package['monthly_downloads'], maxPrecision: 1) }}</td>
                            <td class="py-2.5"><x-status-block :status="App\Enums\PortStatus::from($package['statuses'][$language->key])" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</x-layout>
