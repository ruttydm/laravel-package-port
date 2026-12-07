@use('Illuminate\Support\Number')
@props(['option', 'language' => null])
@php($badge = 'px-1 py-px text-[9px] font-bold tracking-wide uppercase ring-1 ring-inset')

<li {{ $attributes->class('grid gap-x-6 gap-y-2 py-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,4fr)]') }} data-option="{{ $option['ref'] }}">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="{{ $badge }} ring-zinc-400 text-zinc-700 dark:text-zinc-300">{{ $language?->name ?? $option['language'] }}</span>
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
        @if ($option['description'])
            <p class="mt-1 text-sm text-zinc-700 dark:text-zinc-300">{{ $option['description'] }}</p>
        @endif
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
            <div><dt class="inline">{{ $language?->framework ?? 'Framework' }}</dt> <dd class="inline font-bold text-black dark:text-white">{{ $option['stats']['framework_version'] }}</dd>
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
