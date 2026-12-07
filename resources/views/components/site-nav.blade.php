@php($tab = 'flex h-11 items-center px-4 text-[15px] font-bold ring-2 ring-black ring-inset dark:ring-white')
<nav class="flex flex-wrap items-center gap-2 pt-4" aria-label="Views">
    <a href="{{ route('directory.index') }}" @if (request()->routeIs('directory.*')) aria-current="page" @endif @class([$tab, 'bg-black text-white dark:bg-white dark:text-black' => request()->routeIs('directory.*'), 'hover:bg-zinc-100 dark:hover:bg-zinc-900' => ! request()->routeIs('directory.*')])>Package directory</a>
    <a href="{{ route('ports.index') }}" @if (request()->routeIs('ports.index')) aria-current="page" @endif @class([$tab, 'bg-black text-white dark:bg-white dark:text-black' => request()->routeIs('ports.index'), 'hover:bg-zinc-100 dark:hover:bg-zinc-900' => ! request()->routeIs('ports.index')])>Port status</a>
    <a href="{{ route('agents') }}" @if (request()->routeIs('agents')) aria-current="page" @endif class="ml-2 text-[13px] font-medium underline underline-offset-3 hover:text-red-600 dark:hover:text-red-400">JSON API &amp; MCP</a>
</nav>
