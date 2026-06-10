<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-bone text-ink antialiased">
    <div class="flex min-h-screen">
        <aside class="hidden w-64 shrink-0 border-r-2 border-ink bg-ink p-4 text-paper md:block">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="mb-8 flex items-center gap-2">
                <span class="border-2 border-paper bg-signal px-2 py-1 text-lg font-bold">FB</span>
                <span class="font-bold tracking-tight uppercase">Admin</span>
            </a>

            <nav class="space-y-1 text-sm">
                @php
                    $links = [
                        ['admin.dashboard', 'Dashboard'],
                        ['admin.categories', 'Categories'],
                        ['admin.packages', 'Packages'],
                        ['admin.orders', 'Orders'],
                        ['admin.invoices', 'Invoices'],
                        ['admin.deposits', 'Deposits'],
                        ['admin.users', 'Users'],
                        ['admin.settings', 'Settings'],
                    ];
                @endphp
                @foreach ($links as [$route, $label])
                    <a href="{{ route($route) }}" wire:navigate
                       class="block border-2 px-3 py-2 font-bold uppercase tracking-wide {{ request()->routeIs($route.'*') ? 'border-acid bg-acid text-ink' : 'border-transparent hover:border-paper' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-8 border-t-2 border-paper/20 pt-4">
                <a href="{{ route('dashboard') }}" wire:navigate class="block border-2 border-paper px-3 py-2 text-center font-bold uppercase tracking-wide hover:bg-paper hover:text-ink">← Client area</a>
            </div>
        </aside>

        <div class="flex-1">
            <header class="flex items-center justify-between border-b-2 border-ink bg-paper px-6 py-3">
                <span class="font-mono text-xs tracking-widest uppercase">Fable Billing // Control Room</span>
                <div class="flex items-center gap-2">
                    <span class="badge bg-lilac">{{ auth()->user()?->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-signal">Exit</button>
                    </form>
                </div>
            </header>

            <main class="p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
