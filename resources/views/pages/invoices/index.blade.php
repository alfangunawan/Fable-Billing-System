<?php

use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public function render()
    {
        return $this->view([
            'invoices' => auth()->user()->invoices()->latest()->paginate(15),
        ]);
    }
};
?>

<div class="space-y-6">
    <h1 class="text-4xl font-bold uppercase">Invoices_</h1>

    @if ($invoices->isEmpty())
        <div class="card-flat p-12 text-center font-mono text-sm text-ash">No invoices yet.</div>
    @else
        <table class="table-brutal">
            <thead>
                <tr><th>Number</th><th>Type</th><th>Status</th><th>Total</th><th>Due</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td class="font-mono font-bold">{{ $invoice->number }}</td>
                        <td class="font-mono">{{ $invoice->type }}</td>
                        <td><x-status-badge :status="$invoice->status->value" /></td>
                        <td class="font-mono">{{ \App\Support\Money::format($invoice->total) }}</td>
                        <td class="font-mono">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                        <td><a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="btn btn-sm">{{ $invoice->isUnpaid() ? 'Pay' : 'View' }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $invoices->links() }}
    @endif
</div>
