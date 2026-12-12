<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>{{ isset($title) ? $title.' · AGL Admin' : 'AGL Admin' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

	<link rel="icon" type="image/svg+xml" href="/favicon.svg">
	<link rel="stylesheet" href="{{ twcss('/css/main.css') }}">
	<link rel="stylesheet" href="{{ twcss('/css/admin.css') }}">
	@fluxAppearance
</head>
<body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-950">
	@php($activeSeason = \App\Models\Year::where('active', 1)->first())

	<flux:sidebar sticky stashable class="border-r border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

		<a href="{{ route('admin.index') }}" wire:navigate class="flex items-center gap-3 px-2 py-1">
			<span class="flex size-9 items-center justify-center rounded-lg bg-green-500 text-white shadow-sm">
				<svg class="size-5" role="img" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 416 512"><path fill="currentColor" d="M96 416h224c0 17.7-14.3 32-32 32h-16c-17.7 0-32 14.3-32 32v20c0 6.6-5.4 12-12 12h-40c-6.6 0-12-5.4-12-12v-20c0-17.7-14.3-32-32-32h-16c-17.7 0-32-14.3-32-32zm320-208c0 74.2-39 139.2-97.5 176h-221C39 347.2 0 282.2 0 208 0 93.1 93.1 0 208 0s208 93.1 208 208zm-180.1 43.9c18.3 0 33.1-14.8 33.1-33.1 0-14.4-9.3-26.3-22.1-30.9 9.6 26.8-15.6 51.3-41.9 41.9 4.6 12.8 16.5 22.1 30.9 22.1zm49.1 46.9c0-14.4-9.3-26.3-22.1-30.9 9.6 26.8-15.6 51.3-41.9 41.9 4.6 12.8 16.5 22.1 30.9 22.1 18.3 0 33.1-14.9 33.1-33.1zm64-64c0-14.4-9.3-26.3-22.1-30.9 9.6 26.8-15.6 51.3-41.9 41.9 4.6 12.8 16.5 22.1 30.9 22.1 18.3 0 33.1-14.9 33.1-33.1z"></path></svg>
			</span>
			<span class="leading-tight">
				<span class="block text-sm font-semibold text-zinc-900 dark:text-white">Appliance Golf League</span>
				<span class="block text-xs text-zinc-500 dark:text-zinc-400">League admin</span>
			</span>
		</a>

		@if ($activeSeason)
			<div class="mx-2 flex items-center justify-between rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm dark:border-green-900 dark:bg-green-900/30">
				<span class="text-zinc-600 dark:text-zinc-300">Current season</span>
				<span class="font-semibold text-green-800 dark:text-green-300">{{ $activeSeason->name }}</span>
			</div>
		@endif

		<flux:navlist variant="outline">
			<flux:navlist.item icon="squares-2x2" href="{{ route('admin.index') }}" :current="request()->routeIs('admin.index')">Dashboard</flux:navlist.item>

			<flux:navlist.group heading="Season" class="mt-4">
				<flux:navlist.item icon="calendar-days" href="{{ route('admin.weeks.index') }}" :current="request()->routeIs('admin.weeks.*', 'week-score-edit')">Weeks &amp; scores</flux:navlist.item>
				<flux:navlist.item icon="user-group" href="{{ route('admin.teams.index') }}" :current="request()->routeIs('admin.teams.*')">Teams</flux:navlist.item>
				<flux:navlist.item icon="banknotes" href="{{ route('admin.dues.index') }}" :current="request()->routeIs('admin.dues.*')">Dues</flux:navlist.item>
				<flux:navlist.item icon="trophy" href="{{ route('admin.results.index') }}" :current="request()->routeIs('admin.results.*')">Results</flux:navlist.item>
			</flux:navlist.group>

			<flux:navlist.group heading="People" class="mt-4">
				<flux:navlist.item icon="users" href="{{ route('admin.users.index') }}" :current="request()->routeIs('admin.users.*')">Members</flux:navlist.item>
				<flux:navlist.item icon="queue-list" href="{{ route('admin.waitlist.index') }}" :current="request()->routeIs('admin.waitlist.*')">Waitlist</flux:navlist.item>
			</flux:navlist.group>

			<flux:navlist.group heading="League" class="mt-4">
				<flux:navlist.item icon="calendar" href="{{ route('admin.years.index') }}" :current="request()->routeIs('admin.years.*')">Seasons</flux:navlist.item>
				<flux:navlist.item icon="sparkles" href="{{ route('admin.seasons.create') }}" :current="request()->routeIs('admin.seasons.*')">Set up a new season</flux:navlist.item>
			</flux:navlist.group>
		</flux:navlist>

		<flux:spacer />

		<flux:navlist variant="outline">
			<flux:navlist.item icon="arrow-top-right-on-square" href="{{ route('home') }}">View public site</flux:navlist.item>
		</flux:navlist>

		@auth
			<flux:dropdown position="top" align="start" class="max-lg:hidden">
				<flux:profile :name="auth()->user()->name" :initials="collect(explode(' ', auth()->user()->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('')" />

				<flux:menu>
					<flux:menu.item icon="home" href="{{ route('home') }}">Public site</flux:menu.item>
					<flux:menu.separator />
					<form method="POST" action="{{ route('logout') }}">
						@csrf
						<flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle">Log out</flux:menu.item>
					</form>
				</flux:menu>
			</flux:dropdown>
		@endauth
    </flux:sidebar>

    <flux:header class="border-b border-zinc-200 bg-white lg:hidden dark:border-zinc-800 dark:bg-zinc-900">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
		<span class="ms-2 text-sm font-semibold text-zinc-900 dark:text-white">AGL admin</span>
		<flux:spacer />
		@if ($activeSeason)
			<flux:badge color="green" size="sm">{{ $activeSeason->name }}</flux:badge>
		@endif
    </flux:header>

    <flux:main class="lg:px-10! lg:py-8!">
		<div class="mx-auto max-w-6xl">
			{{ $slot }}
		</div>
	</flux:main>

	@persist('toast')
        <flux:toast />
    @endpersist

	@fluxScripts
</body>
</html>
