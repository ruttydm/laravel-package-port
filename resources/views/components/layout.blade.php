@props(['title', 'description' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif

        <title>{{ $title }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white font-sans text-black antialiased dark:bg-zinc-950 dark:text-white">
        <div class="mx-auto flex max-w-7xl flex-col px-5 pb-16 lg:px-12 lg:pb-30">
            <nav class="flex flex-wrap gap-x-5 gap-y-1 pt-4 text-[13px] font-bold" aria-label="Views">
                <a href="{{ route('ports.index') }}" class="underline-offset-3 hover:text-red-600 hover:underline dark:hover:text-red-400">Package port status</a>
                <a href="{{ route('capabilities.index') }}" @class(['underline-offset-3 hover:text-red-600 hover:underline dark:hover:text-red-400', 'underline' => request()->routeIs('capabilities.*')])>Options by capability</a>
                <a href="{{ route('api.index') }}" class="underline-offset-3 hover:text-red-600 hover:underline dark:hover:text-red-400">JSON API</a>
            </nav>

            {{ $slot }}
        </div>
    </body>
</html>
