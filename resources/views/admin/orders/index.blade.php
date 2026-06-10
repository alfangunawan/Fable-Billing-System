<?php

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function updatedStatus()
    {
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            'orders' => Order::query()
                ->with('user', 'package')
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('uuid', 'like', "%{$this->search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$this->search}%"));
                }))
                ->latest()
                ->paginate(20),
        ]);
    }
};
?>

<div class="space-y-6">
    <h1 class="text-3xl font-bold uppercase">Orders_</h1>

    <div class="card flex flex-wrap items-end gap-4 p-4">
        <div class="min-w-56 flex-1">
            <label class="label">Search (name / uuid / email)</label>
            <input class="input" type="text" wire:model.live.debounce.400ms="search">
        </div>
        <div>
            <label class="label">Status</label>
            <select class="input" wire:model.live="status">
                <option value="">All</option>
                @foreach (['pending', 'provisioning', 'active', 'suspended', 'terminated', 'cancelled', 'failed'] as $option)
                    <option value="{{ $option }}">{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <table class="table-brutal">
        <thead>
            <tr><th>Service</th><th>Client</th><th>Package</th><th>Status</th><th>Due</th><th>Price</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="font-bold">{{ $order->name }}</td>
                    <td class="font-mono text-xs">{{ $order->user->email }}</td>
                    <td>{{ $order->package->name }}</td>
                    <td><x-status-badge :status="$order->status->value" /></td>
                    <td class="font-mono text-xs">{{ $order->due_date?->format('d M Y') ?? '—' }}</td>
                    <td class="font-mono text-xs">{{ \App\Support\Money::format($order->price) }}{{ $order->cycle->shortLabel() }}</td>
                    <td><a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="btn btn-sm">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center font-mono text-ash">No orders found.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $orders->links() }}
</div>
