<?php

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Deposit;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public function render()
    {
        return $this->view([
            'revenueMonth' => (float) Invoice::query()
                ->where('status', InvoiceStatus::Paid->value)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
            'activeOrders' => Order::query()->where('status', OrderStatus::Active->value)->count(),
            'pendingDeposits' => Deposit::query()->where('status', 'pending')->count(),
            'userCount' => User::query()->count(),
            'failedOrders' => Order::query()->where('status', OrderStatus::Failed->value)->with('user', 'package')->latest()->take(5)->get(),
            'recentOrders' => Order::query()->with('user', 'package')->latest()->take(8)->get(),
        ]);
    }
};
?>

<div class="space-y-8">
    <h1 class="text-3xl font-bold uppercase">Control room_</h1>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card bg-acid p-6">
            <p class="label">Revenue this month</p>
            <p class="text-2xl font-bold">{{ \App\Support\Money::format($revenueMonth) }}</p>
        </div>
        <div class="card p-6">
            <p class="label">Active services</p>
            <p class="text-4xl font-bold">{{ $activeOrders }}</p>
        </div>
        <div class="card p-6 {{ $pendingDeposits ? 'bg-lilac' : '' }}">
            <p class="label">Pending deposits</p>
            <p class="text-4xl font-bold">{{ $pendingDeposits }}</p>
        </div>
        <div class="card p-6">
            <p class="label">Users</p>
            <p class="text-4xl font-bold">{{ $userCount }}</p>
        </div>
    </div>

    @if ($failedOrders->isNotEmpty())
        <div class="card border-signal p-6" style="box-shadow: 4px 4px 0 0 var(--color-signal);">
            <h2 class="mb-4 text-xl font-bold uppercase text-signal">⚠ Failed provisions</h2>
            <div class="space-y-2 font-mono text-xs">
                @foreach ($failedOrders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-2 border-2 border-ink bg-white p-3 hover:bg-acid">
                        <span class="font-bold">{{ $order->name }}</span>
                        <span>{{ $order->user->email }}</span>
                        <span class="truncate text-signal">{{ Str::limit($order->provision_error, 60) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <h2 class="mb-4 text-xl font-bold uppercase">Latest orders</h2>
        <table class="table-brutal">
            <thead>
                <tr><th>Service</th><th>Client</th><th>Package</th><th>Status</th><th>Created</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($recentOrders as $order)
                    <tr>
                        <td class="font-bold">{{ $order->name }}</td>
                        <td class="font-mono text-xs">{{ $order->user->email }}</td>
                        <td>{{ $order->package->name }}</td>
                        <td><x-status-badge :status="$order->status->value" /></td>
                        <td class="font-mono text-xs">{{ $order->created_at->diffForHumans() }}</td>
                        <td><a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="btn btn-sm">Open</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
