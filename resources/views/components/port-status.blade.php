@props(['port'])

@php
    $title = $port->status->description();

    if ($port->status->isPort()) {
        $title .= $port->official ? ' Made by the package\'s original author.' : ' Made by the community, not the package\'s original author.';
    }
@endphp

<div class="flex max-w-64 flex-col items-start gap-1.5">
    <div class="flex items-center gap-2">
        <x-status-block :status="$port->status" :title="$title" />

        @if ($port->status->isPort())
            <span class="text-xs font-medium">{{ $port->official ? 'Official' : 'Community' }}</span>
        @endif
    </div>

    @if ($port->name && $port->url)
        <a href="{{ $port->url }}" target="_blank" rel="noopener" title="{{ $port->name }}" class="text-xs/[17px] font-medium hover:text-red-600 hover:underline dark:hover:text-red-400">{{ $port->shortName() }}&nbsp;<span aria-hidden="true">↗</span></a>
    @endif

    @if ($port->notes)
        <p class="hidden text-xs text-zinc-700 group-data-open:block dark:text-zinc-300 [&_code]:font-mono [&_code]:font-bold">{!! Str::inlineMarkdown($port->notes, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</p>
    @endif

    @if ($port->wireCompatible)
        <p class="hidden text-xs text-zinc-700 group-data-open:block dark:text-zinc-300" title="{{ App\Enums\RelationType::WireCompatibleWith->description() }}"><strong class="font-bold">Wire-compatible:</strong> {{ $port->wireCompatible }}</p>
    @endif

    @if ($port->alternatives)
        <span class="hidden text-[11px] text-zinc-600 group-data-open:block dark:text-zinc-400">
            Also:
            @foreach ($port->alternatives as $alternative)
                @php($relation = $alternative['relation'] ? App\Enums\RelationType::fromAlternative($alternative['relation']) : null)
                <a href="{{ $alternative['url'] }}" target="_blank" rel="noopener" class="font-mono hover:text-red-600 hover:underline dark:hover:text-red-400">{{ $alternative['name'] }}</a>@if ($alternative['official']) <span class="px-1 text-[9px] font-bold tracking-wide text-black uppercase ring-1 ring-black ring-inset dark:text-white dark:ring-white" title="Made by the package's original author">Official</span>@endif<span>@if ($relation) <span class="text-zinc-500" title="{{ $alternative['general_purpose'] ? 'A general-purpose library, not built for Laravel.' : $relation->description() }}">({{ $alternative['general_purpose'] ? 'general-purpose' : Str::lower($relation->label()) }})</span>@endif</span>{{ $loop->last ? '' : ', ' }}
            @endforeach
        </span>
    @endif
</div>
