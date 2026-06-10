<?php

use App\Models\Invoice;
use App\Services\Billing\BillingService;
use App\Services\Billing\InsufficientBalanceException;
use Livewire\Component;

new class extends Component
{
    public Invoice $invoice;

    public function mount()
    {
        abort_unless($this->invoice->user_id === auth()->id(), 403);
    }

    public function payWithBalance(BillingService $billing)
    {
        abort_unless($this->invoice->isUnpaid(), 403);

        try {
            $billing->payWithBalance($this->invoice);
        } catch (InsufficientBalanceException) {
            $this->addError('payment', 'Insufficient wallet balance. Top up your wallet first.');

            return;
        }

        $this->invoice->refresh();
        session()->flash('paid', true);
    }
};
?>

<div class="mx-auto max-w-2xl space-y-6">
    <a href="{{ route('invoices') }}" wire:navigate class="font-mono text-xs font-bold uppercase underline decoration-2 underline-offset-2">← All invoices</a>

    @if (session('paid'))
        <div class="card border-acid-dark bg-acid p-4 font-bold uppercase">✓ Payment received. Your service is being set up.</div>
    @endif

    <div class="card p-8">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-ink pb-6">
            <div>
                <h1 class="font-mono text-2xl font-bold">{{ $invoice->number }}</h1>
                <p class="mt-1 font-mono text-xs text-ash">Issued {{ $invoice->created_at->format('d M Y') }}</p>
                @if ($invoice->due_date)
                    <p class="font-mono text-xs text-ash">Due {{ $invoice->due_date->format('d M Y') }}</p>
                @endif
            </div>
            <x-status-badge :status="$invoice->status->value" class="text-base" />
        </div>

        <table class="mt-6 w-full text-sm">
            <thead>
                <tr class="border-b-2 border-ink font-mono text-xs uppercase tracking-widest">
                    <th class="pb-2 text-left">Item</th>
                    <th class="pb-2 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="font-mono">
                @foreach ($invoice->items as $item)
                    <tr class="border-b-2 border-ink/10">
                        <td class="py-3">{{ $item['description'] }}</td>
                        <td class="py-3 text-right">{{ \App\Support\Money::format($item['amount']) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="py-4 text-right font-bold uppercase">Total</td>
                    <td class="py-4 text-right text-xl font-bold">{{ \App\Support\Money::format($invoice->total) }}</td>
                </tr>
            </tbody>
        </table>

        @if ($invoice->order)
            <p class="font-mono text-xs text-ash">Service: <a href="{{ route('orders.show', $invoice->order) }}" wire:navigate class="font-bold text-ink underline decoration-2">{{ $invoice->order->name }}</a></p>
        @endif

        @if ($invoice->isUnpaid())
            <div class="mt-6 space-y-3 border-t-2 border-ink pt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-mono text-sm">Wallet balance: <span class="font-bold">{{ \App\Support\Money::format(auth()->user()->balance) }}</span></p>
                    <button wire:click="payWithBalance" wire:confirm="Pay {{ \App\Support\Money::format($invoice->total) }} from your wallet?" class="btn btn-acid" wire:loading.attr="disabled">
                        <span wire:loading.remove>Pay with balance</span>
                        <span wire:loading>Processing…</span>
                    </button>
                </div>
                @error('payment')
                    <p class="border-2 border-signal bg-signal/10 p-3 font-mono text-xs font-bold text-signal">
                        {{ $message }} <a href="{{ route('wallet') }}" wire:navigate class="underline">Go to wallet →</a>
                    </p>
                @enderror
            </div>
        @elseif ($invoice->paid_at)
            <p class="mt-6 border-t-2 border-ink pt-4 font-mono text-xs text-ash">
                Paid {{ $invoice->paid_at->format('d M Y H:i') }} via {{ $invoice->payment_method }}.
            </p>
        @endif
    </div>
</div>
