<?php

use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public function render()
    {
        return $this->view([
            'orders' => auth()->user()->orders()->with('package')->latest()->paginate(15),
        ]);
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-4xl font-bold uppercase">Services_</h1>
        <a href="{{ route('store') }}" wire:navigate class="btn btn-acid">+ New service</a>
    </div>

    @if ($orders->isEmpty())
        <div class="card-flat p-12 text-center font-mono text-sm text-ash">
            No services yet. <a href="{{ route('store') }}" wire:navigate class="font-bold text-ink underline decoration-2">Deploy one →</a>
        </div>
    @else
        <table class="table-brutal">
            <thead>
                <tr><th>Service</th><th>Package</th><th>Status</th><th>Price</th><th>Due date</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td class="font-bold">{{ $order->name }}</td>
                        <td>{{ $order->package->name }}</td>
                        <td><x-status-badge :status="$order->status->value" /></td>
                        <td class="font-mono">{{ \App\Support\Money::format($order->price) }} <span class="text-xs text-ash">{{ $order->cycle->shortLabel() }}</span></td>
                        <td class="font-mono">{{ $order->due_date?->format('d M Y') ?? '—' }}</td>
                        <td><a href="{{ route('orders.show', $order) }}" wire:navigate class="btn btn-sm">Manage</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $orders->links() }}
    @endif
</div>
