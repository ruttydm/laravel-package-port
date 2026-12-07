@props(['languages', 'current', 'route', 'parameters' => []])

<div class="flex gap-2" role="group" aria-label="Language">
    @foreach ($languages as $language)
        <a
            href="{{ route($route, [...$parameters, 'language' => $language->key]) }}"
            @if ($language->key === $current->key) aria-current="page" @endif
            @class([
                'flex h-11 items-center px-4 text-[15px] font-bold ring-2 ring-black ring-inset dark:ring-white',
                'bg-black text-white dark:bg-white dark:text-black' => $language->key === $current->key,
                'hover:bg-zinc-100 dark:hover:bg-zinc-900' => $language->key !== $current->key,
            ])
        >{{ $language->name }}</a>
    @endforeach
</div>
