<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-bone text-ink antialiased">
    <div class="marquee-border overflow-hidden whitespace-nowrap px-4">
        <span>FABLE BILLING /// AUTOMATED DIGITAL SERVICES /// PAY. DEPLOY. PLAY. /// FABLE BILLING /// AUTOMATED DIGITAL SERVICES /// PAY. DEPLOY. PLAY.</span>
    </div>

    <header class="border-b-2 border-ink bg-paper">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2">
                <span class="border-2 border-ink bg-acid px-2 py-1 text-xl font-bold shadow-brutal-sm">FB</span>
                <span class="text-xl font-bold tracking-tight uppercase">Fable Billing</span>
            </a>

            <nav class="flex flex-wrap items-center gap-2 text-sm">
                <a href="{{ route('dashboard') }}" wire:navigate class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">Dashboard</a>
                <a href="{{ route('store') }}" wire:navigate class="nav-link {{ request()->routeIs('store*') ? 'nav-link-active' : '' }}">Store</a>
                <a href="{{ route('orders') }}" wire:navigate class="nav-link {{ request()->routeIs('orders*') ? 'nav-link-active' : '' }}">Services</a>
                <a href="{{ route('invoices') }}" wire:navigate class="nav-link {{ request()->routeIs('invoices*') ? 'nav-link-active' : '' }}">Invoices</a>
                <a href="{{ route('wallet') }}" wire:navigate class="nav-link {{ request()->routeIs('wallet') ? 'nav-link-active' : '' }}">Wallet</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('wallet') }}" wire:navigate class="badge bg-acid shadow-brutal-sm" title="Wallet balance">
                    {{ \App\Support\Money::format(auth()->user()?->balance) }}
                </a>
                @if (auth()->user()?->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-ink">Admin</a>
                @endif
                <a href="{{ route('profile') }}" wire:navigate class="btn btn-sm {{ request()->routeIs('profile') ? 'bg-acid' : '' }}">{{ Str::limit(auth()->user()?->name, 12) }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-signal">Exit</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        {{ $slot }}
    </main>

    <footer class="mt-12 border-t-2 border-ink bg-ink py-6 text-center font-mono text-xs tracking-widest text-bone uppercase">
        Fable Billing — built different. {{ date('Y') }}
    </footer>
</body>
</html>
