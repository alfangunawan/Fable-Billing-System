<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\Billing\BillingService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public function updatedStatus()
    {
        $this->resetPage();
    }

    public function markPaid(BillingService $billing, int $invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isUnpaid()) {
            $billing->markPaid($invoice, 'manual (admin)');
        }
    }

    public function cancel(int $invoiceId)
    {
        Invoice::where('id', $invoiceId)
            ->where('status', InvoiceStatus::Unpaid->value)
            ->update(['status' => InvoiceStatus::Cancelled->value]);
    }

    public function render()
    {
        return $this->view([
            'invoices' => Invoice::query()
                ->with('user', 'order')
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->latest()
                ->paginate(20),
        ]);
    }
};
?>

<div class="space-y-6">
    <h1 class="text-3xl font-bold uppercase">Invoices_</h1>

    <div class="card flex items-end gap-4 p-4">
        <div>
            <label class="label">Status</label>
            <select class="input" wire:model.live="status">
                <option value="">All</option>
                <option value="unpaid">Unpaid</option>
                <option value="paid">Paid</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
    </div>

    <table class="table-brutal">
        <thead>
            <tr><th>Number</th><th>Client</th><th>Type</th><th>Status</th><th>Total</th><th>Due</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td class="font-mono font-bold">{{ $invoice->number }}</td>
                    <td class="font-mono text-xs">{{ $invoice->user->email }}</td>
                    <td class="font-mono">{{ $invoice->type }}</td>
                    <td><x-status-badge :status="$invoice->status->value" /></td>
                    <td class="font-mono">{{ \App\Support\Money::format($invoice->total) }}</td>
                    <td class="font-mono text-xs">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                    <td class="space-x-1 whitespace-nowrap">
                        @if ($invoice->isUnpaid())
                            <button wire:click="markPaid({{ $invoice->id }})" wire:confirm="Mark {{ $invoice->number }} as paid?" class="btn btn-sm btn-acid">Paid</button>
                            <button wire:click="cancel({{ $invoice->id }})" wire:confirm="Cancel this invoice?" class="btn btn-sm btn-signal">Void</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center font-mono text-ash">No invoices.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $invoices->links() }}
</div>
