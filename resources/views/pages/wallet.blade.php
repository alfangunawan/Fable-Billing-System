<?php

use App\Models\Deposit;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $amount = '';

    public string $notes = '';

    public function requestDeposit()
    {
        $this->validate([
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        Deposit::create([
            'user_id' => auth()->id(),
            'amount' => (float) $this->amount,
            'method' => 'manual',
            'notes' => $this->notes,
        ]);

        $this->reset('amount', 'notes');
        session()->flash('deposit_requested', true);
    }

    public function render()
    {
        return $this->view([
            'deposits' => auth()->user()->deposits()->latest()->take(10)->get(),
            'transactions' => auth()->user()->transactions()->latest()->paginate(10),
        ]);
    }
};
?>

<div class="space-y-8">
    <h1 class="text-4xl font-bold uppercase">Wallet_</h1>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <div class="card bg-acid p-8">
                <p class="label">Current balance</p>
                <p class="text-5xl font-bold">{{ \App\Support\Money::format(auth()->user()->balance) }}</p>
            </div>

            <form wire:submit="requestDeposit" class="card space-y-4 p-8">
                <h2 class="text-xl font-bold uppercase">Top up_</h2>
                <p class="font-mono text-xs text-ash">Transfer manually, then submit a deposit request. An admin verifies and credits your wallet.</p>

                @if (session('deposit_requested'))
                    <div class="border-2 border-ink bg-acid p-3 font-mono text-xs font-bold uppercase">✓ Request submitted — awaiting approval.</div>
                @endif

                <div>
                    <label class="label" for="amount">Amount</label>
                    <input class="input" type="number" step="0.01" min="1" id="amount" wire:model="amount" placeholder="100000">
                    @error('amount') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="notes">Transfer reference / note</label>
                    <textarea class="input" id="notes" rows="2" wire:model="notes" placeholder="e.g. bank transfer ref #12345"></textarea>
                    @error('notes') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-acid w-full" wire:loading.attr="disabled">Submit deposit request</button>
            </form>

            <div class="card-flat p-6">
                <h3 class="mb-3 font-bold uppercase">Recent deposit requests</h3>
                <div class="space-y-2 font-mono text-xs">
                    @forelse ($deposits as $deposit)
                        <div class="flex items-center justify-between gap-2 border-b-2 border-ink/10 pb-2">
                            <span>{{ $deposit->created_at->format('d M Y') }}</span>
                            <span class="font-bold">{{ \App\Support\Money::format($deposit->amount) }}</span>
                            <x-status-badge :status="$deposit->status->value" />
                        </div>
                    @empty
                        <p class="text-ash">None yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <h2 class="mb-4 text-xl font-bold uppercase">Ledger</h2>
            <table class="table-brutal">
                <thead>
                    <tr><th>Date</th><th>Description</th><th>Amount</th><th>Balance</th></tr>
                </thead>
                <tbody class="font-mono text-xs">
                    @forelse ($transactions as $tx)
                        <tr>
                            <td>{{ $tx->created_at->format('d M y H:i') }}</td>
                            <td>{{ $tx->description }}</td>
                            <td class="font-bold {{ $tx->type === 'credit' ? 'text-acid-dark' : 'text-signal' }}">
                                {{ $tx->type === 'credit' ? '+' : '−' }}{{ \App\Support\Money::format($tx->amount) }}
                            </td>
                            <td>{{ \App\Support\Money::format($tx->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-ash">No transactions.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $transactions->links() }}</div>
        </div>
    </div>
</div>
