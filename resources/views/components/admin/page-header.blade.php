@props(['title', 'description' => null, 'eyebrow' => null])

<div {{ $attributes->class('flex flex-col gap-4 border-b border-zinc-200 pb-6 sm:flex-row sm:items-end sm:justify-between dark:border-zinc-700') }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="mb-1 text-xs font-semibold tracking-wider text-green-700 uppercase dark:text-green-400">{{ $eyebrow }}</p>
        @endif

        <flux:heading size="xl" level="1">{{ $title }}</flux:heading>

        @if ($description)
            <flux:text class="mt-1">{{ $description }}</flux:text>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
