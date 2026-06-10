<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Billing\BillingService;
use Livewire\Component;

new class extends Component
{
    public Order $order;

    public function mount()
    {
        abort_unless($this->order->user_id === auth()->id(), 403);
    }

    public function renewNow(BillingService $billing)
    {
        abort_unless($this->order->status === OrderStatus::Active, 403);

        $invoice = $billing->issueRenewalInvoice($this->order)
            ?? $this->order->unpaidInvoice();

        if ($invoice) {
            return $this->redirect(route('invoices.show', $invoice), navigate: true);
        }
    }

    public function cancelOrder(BillingService $billing)
    {
        abort_unless(in_array($this->order->status, [OrderStatus::Pending, OrderStatus::Failed], true), 403);

        $billing->cancel($this->order);
        $this->order->refresh();
    }

    public function render()
    {
        return $this->view([
            'unpaidInvoice' => $this->order->unpaidInvoice(),
            'invoices' => $this->order->invoices()->latest()->get(),
            'panelUrl' => Setting::get('pterodactyl.url'),
        ]);
    }
};
?>

<div class="mx-auto max-w-4xl space-y-8">
    <a href="{{ route('orders') }}" wire:navigate class="font-mono text-xs font-bold uppercase underline decoration-2 underline-offset-2">← All services</a>

    <div class="card p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <x-status-badge :status="$order->status->value" />
                <h1 class="mt-2 text-3xl font-bold uppercase">{{ $order->name }}</h1>
                <p class="font-mono text-xs text-ash">{{ $order->package->name }} · #{{ $order->uuid }}</p>
            </div>
            <div class="text-right">
                <p class="label">Renewal</p>
                <p class="text-2xl font-bold">{{ \App\Support\Money::format($order->price) }}<span class="font-mono text-sm text-ash">{{ $order->cycle->shortLabel() }}</span></p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 border-t-2 border-ink/10 pt-6 font-mono text-sm sm:grid-cols-3">
            <div>
                <p class="label">Due date</p>
                <p class="font-bold {{ $order->isOverdue() ? 'text-signal' : '' }}">{{ $order->due_date?->format('d M Y') ?? '—' }}</p>
            </div>
            <div>
                <p class="label">Created</p>
                <p class="font-bold">{{ $order->created_at->format('d M Y') }}</p>
            </div>
            <div>
                <p class="label">Last renewed</p>
                <p class="font-bold">{{ $order->last_renewed_at?->format('d M Y') ?? '—' }}</p>
            </div>
        </div>

        @if ($order->status === \App\Enums\OrderStatus::Failed && $order->provision_error)
            <div class="mt-6 border-2 border-signal bg-signal/10 p-4 font-mono text-xs">
                <p class="font-bold uppercase text-signal">Provisioning failed</p>
                <p class="mt-1">{{ $order->provision_error }}</p>
                <p class="mt-2 text-ash">Contact support — or an admin can retry provisioning.</p>
            </div>
        @endif

        <div class="mt-6 flex flex-wrap gap-3 border-t-2 border-ink/10 pt-6">
            @if ($unpaidInvoice)
                <a href="{{ route('invoices.show', $unpaidInvoice) }}" wire:navigate class="btn btn-signal">Pay invoice {{ $unpaidInvoice->number }}</a>
            @endif

            @if ($order->status === \App\Enums\OrderStatus::Active)
                @if ($order->provision_data && $panelUrl && data_get($order->provision_data, 'identifier'))
                    <a href="{{ rtrim($panelUrl, '/') }}/server/{{ data_get($order->provision_data, 'identifier') }}" target="_blank" class="btn btn-ink">Open game panel ↗</a>
                @endif
                @if ($order->cycle->isRecurring() && ! $unpaidInvoice)
                    <button wire:click="renewNow" class="btn" wire:loading.attr="disabled">Renew early</button>
                @endif
            @endif

            @if (in_array($order->status, [\App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::Failed], true))
                <button wire:click="cancelOrder" wire:confirm="Cancel this order? Unpaid invoices will be voided." class="btn btn-signal" wire:loading.attr="disabled">Cancel order</button>
            @endif
        </div>
    </div>

    <div>
        <h2 class="mb-4 text-xl font-bold uppercase">Billing history</h2>
        <table class="table-brutal">
            <thead>
                <tr><th>Invoice</th><th>Type</th><th>Status</th><th>Total</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="font-mono font-bold">{{ $invoice->number }}</td>
                        <td class="font-mono">{{ $invoice->type }}</td>
                        <td><x-status-badge :status="$invoice->status->value" /></td>
                        <td class="font-mono">{{ \App\Support\Money::format($invoice->total) }}</td>
                        <td class="font-mono">{{ $invoice->created_at->format('d M Y') }}</td>
                        <td><a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="btn btn-sm">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center font-mono text-ash">No invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
