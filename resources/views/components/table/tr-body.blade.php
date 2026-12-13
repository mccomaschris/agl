@props(['subheading' => false])

<tr {{ $attributes->merge(['class' => $subheading
		? 'bg-green-600 dark:bg-green-950 [&>tr]:border-green-800 [&>tr]:text-green-100'
		: 'even:bg-white odd:bg-zinc-50/50 dark:even:bg-zinc-900 dark:odd:bg-zinc-900 border-b border-zinc-300 dark:border-zinc-800 last:border-b-0 [&>tr]:last:border-b-0 [&>tr]:border-zinc-300 [&>tr]:text-zinc-500'
		]) }}>
    {{ $slot }}
</tr>
