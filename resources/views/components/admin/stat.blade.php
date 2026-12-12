@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif {{ $attributes->class([
    'group flex items-start gap-4 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900',
    'transition hover:border-green-500/60 hover:shadow-sm' => $href,
]) }}>
    @if ($icon)
        <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-green-50 text-green-700 dark:bg-green-900/40 dark:text-green-400">
            <flux:icon :name="$icon" class="size-5" />
        </div>
    @endif

    <div class="min-w-0">
        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-zinc-900 tabular-nums dark:text-white">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
        @endif
    </div>
</{{ $tag }}>
