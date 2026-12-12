@props(['heading' => null, 'description' => null, 'padded' => true])

<section {{ $attributes->class('rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-900') }}>
    @if ($heading || isset($actions))
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <div class="min-w-0">
                @if ($heading)
                    <flux:heading size="lg">{{ $heading }}</flux:heading>
                @endif
                @if ($description)
                    <flux:text size="sm" class="mt-0.5">{{ $description }}</flux:text>
                @endif
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['px-5 py-4' => $padded])>
        {{ $slot }}
    </div>
</section>
