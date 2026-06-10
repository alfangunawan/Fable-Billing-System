<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Billing\BillingService;
use App\Services\Provisioning\ProvisioningException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public Order $order;

    public function suspend(BillingService $billing)
    {
        $this->attempt(fn () => $billing->suspend($this->order, 'manual'));
    }

    public function unsuspend(BillingService $billing)
    {
        $this->attempt(fn () => $billing->unsuspend($this->order));
    }

    public function terminate(BillingService $billing)
    {
        $this->attempt(fn () => $billing->terminate($this->order));
    }

    public function retryProvision(BillingService $billing)
    {
        $billing->retryProvision($this->order);
        $this->order->refresh();
    }

    public function markInvoicePaid(BillingService $billing, int $invoiceId)
    {
        $invoice = $this->order->invoices()->findOrFail($invoiceId);

        if ($invoice->isUnpaid()) {
            $billing->markPaid($invoice, 'manual (admin)');
        }

        $this->order->refresh();
    }

    protected function attempt(callable $action)
    {
        try {
            $action();
        } catch (ProvisioningException $e) {
            $this->addError('action', $e->getMessage());
        }

        $this->order->refresh();
    }

    public function render()
    {
        return $this->view([
            'invoices' => $this->order->invoices()->latest()->get(),
        ]);
    }
};
?>

<div class="space-y-8">
    <a href="{{ route('admin.orders') }}" wire:navigate class="font-mono text-xs font-bold uppercase underline decoration-2">← All orders</a>

    <div class="card p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <x-status-badge :status="$order->status->value" />
                <h1 class="mt-2 text-2xl font-bold uppercase">{{ $order->name }}</h1>
                <p class="font-mono text-xs text-ash">#{{ $order->uuid }}</p>
            </div>
            <div class="text-right font-mono text-sm">
                <p><span class="text-ash">Client:</span> <a href="{{ route('admin.users.show', $order->user) }}" wire:navigate class="font-bold underline decoration-2">{{ $order->user->email }}</a></p>
                <p><span class="text-ash">Package:</span> {{ $order->package->name }}</p>
                <p><span class="text-ash">Price:</span> {{ \App\Support\Money::format($order->price) }}{{ $order->cycle->shortLabel() }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 border-t-2 border-ink/10 pt-6 font-mono text-xs sm:grid-cols-4">
            <div><p class="label">Due date</p><p class="font-bold">{{ $order->due_date?->format('d M Y') ?? '—' }}</p></div>
            <div><p class="label">Server ID</p><p class="font-bold">{{ $order->external_id ?? '—' }}</p></div>
            <div><p class="label">Panel user</p><p class="font-bold">{{ $order->external_user_id ?? '—' }}</p></div>
            <div><p class="label">Identifier</p><p class="font-bold">{{ data_get($order->provision_data, 'identifier', '—') }}</p></div>
        </div>

        @if ($order->provision_error)
            <div class="mt-4 border-2 border-signal bg-signal/10 p-3 font-mono text-xs">
                <span class="font-bold uppercase text-signal">Last provisioning error:</span> {{ $order->provision_error }}
            </div>
        @endif

        @error('action')
            <div class="mt-4 border-2 border-signal bg-signal/10 p-3 font-mono text-xs font-bold text-signal">{{ $message }}</div>
        @enderror

        <div class="mt-6 flex flex-wrap gap-3 border-t-2 border-ink/10 pt-6">
            @if ($order->status === OrderStatus::Active)
                <button wire:click="suspend" wire:confirm="Suspend this service?" class="btn btn-signal">Suspend</button>
            @endif
            @if ($order->status === OrderStatus::Suspended)
                <button wire:click="unsuspend" class="btn btn-acid">Unsuspend</button>
            @endif
            @if ($order->status === OrderStatus::Failed)
                <button wire:click="retryProvision" class="btn btn-acid">Retry provisioning</button>
            @endif
            @if (in_array($order->status, [OrderStatus::Active, OrderStatus::Suspended, OrderStatus::Failed], true))
                <button wire:click="terminate" wire:confirm="TERMINATE this service? The server will be deleted from the panel. This cannot be undone." class="btn btn-ink">Terminate</button>
            @endif
        </div>
    </div>

    <div>
        <h2 class="mb-4 text-xl font-bold uppercase">Invoices</h2>
        <table class="table-brutal">
            <thead>
                <tr><th>Number</th><th>Type</th><th>Status</th><th>Total</th><th>Paid at</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="font-mono font-bold">{{ $invoice->number }}</td>
                        <td class="font-mono">{{ $invoice->type }}</td>
                        <td><x-status-badge :status="$invoice->status->value" /></td>
                        <td class="font-mono">{{ \App\Support\Money::format($invoice->total) }}</td>
                        <td class="font-mono text-xs">{{ $invoice->paid_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td>
                            @if ($invoice->isUnpaid())
                                <button wire:click="markInvoicePaid({{ $invoice->id }})" wire:confirm="Mark {{ $invoice->number }} as paid? This will trigger provisioning/renewal." class="btn btn-sm btn-acid">Mark paid</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center font-mono text-ash">No invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
