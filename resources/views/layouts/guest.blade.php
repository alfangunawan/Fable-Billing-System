<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-bone text-ink antialiased">
    <div class="marquee-border overflow-hidden whitespace-nowrap px-4">
        <span>FABLE BILLING /// AUTOMATED DIGITAL SERVICES /// PAY. DEPLOY. PLAY. /// FABLE BILLING /// AUTOMATED DIGITAL SERVICES /// PAY. DEPLOY. PLAY.</span>
    </div>

    <main class="flex min-h-[calc(100vh-120px)] items-center justify-center px-4 py-12">
        {{ $slot }}
    </main>

    <footer class="border-t-2 border-ink bg-ink py-4 text-center font-mono text-xs tracking-widest text-bone uppercase">
        Fable Billing — built different. {{ date('Y') }}
    </footer>
</body>
</html>
