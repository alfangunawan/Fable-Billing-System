<?php

use App\Enums\InvoiceStatus;
use App\Support\Money;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        $user = auth()->user();

        return $this->view([
            'activeCount' => $user->orders()->where('status', 'active')->count(),
            'suspendedCount' => $user->orders()->where('status', 'suspended')->count(),
            'unpaidInvoices' => $user->invoices()->where('status', InvoiceStatus::Unpaid->value)->orderBy('due_date')->get(),
            'recentOrders' => $user->orders()->with('package')->latest()->take(5)->get(),
        ]);
    }
};
?>

<div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold uppercase">Dashboard_</h1>
            <p class="font-mono text-sm text-ash">Hello, {{ auth()->user()->name }}.</p>
        </div>
        <a href="{{ route('store') }}" wire:navigate class="btn btn-acid">+ Deploy new service</a>
    </div>

    <div class="grid gap-6 sm:grid-cols-3">
        <div class="card p-6">
            <p class="label">Active services</p>
            <p class="text-5xl font-bold">{{ $activeCount }}</p>
        </div>
        <div class="card p-6 {{ $suspendedCount ? 'bg-signal text-paper' : '' }}">
            <p class="label {{ $suspendedCount ? 'text-paper' : '' }}">Suspended</p>
            <p class="text-5xl font-bold">{{ $suspendedCount }}</p>
        </div>
        <div class="card bg-acid p-6">
            <p class="label">Wallet balance</p>
            <p class="text-3xl font-bold">{{ \App\Support\Money::format(auth()->user()->balance) }}</p>
        </div>
    </div>

    @if ($unpaidInvoices->isNotEmpty())
        <div class="card border-signal p-6" style="box-shadow: 4px 4px 0 0 var(--color-signal);">
            <h2 class="mb-4 text-xl font-bold uppercase text-signal">⚠ Unpaid invoices</h2>
            <div class="space-y-2">
                @foreach ($unpaidInvoices as $invoice)
                    <a href="{{ route('invoices.show', $invoice) }}" wire:navigate
                       class="flex flex-wrap items-center justify-between gap-2 border-2 border-ink bg-white p-3 font-mono text-sm hover:bg-acid">
                        <span class="font-bold">{{ $invoice->number }}</span>
                        <span>due {{ $invoice->due_date?->format('d M Y') ?? '—' }}</span>
                        <span class="font-bold">{{ \App\Support\Money::format($invoice->total) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <h2 class="mb-4 text-xl font-bold uppercase">Recent services</h2>
        @if ($recentOrders->isEmpty())
            <div class="card-flat p-8 text-center font-mono text-sm text-ash">
                Nothing here yet. <a href="{{ route('store') }}" wire:navigate class="font-bold text-ink underline decoration-2">Browse the store →</a>
            </div>
        @else
            <table class="table-brutal">
                <thead>
                    <tr><th>Service</th><th>Package</th><th>Status</th><th>Due</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($recentOrders as $order)
                        <tr>
                            <td class="font-bold">{{ $order->name }}</td>
                            <td>{{ $order->package->name }}</td>
                            <td><x-status-badge :status="$order->status->value" /></td>
                            <td class="font-mono">{{ $order->due_date?->format('d M Y') ?? '—' }}</td>
                            <td><a href="{{ route('orders.show', $order) }}" wire:navigate class="btn btn-sm">Manage</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
