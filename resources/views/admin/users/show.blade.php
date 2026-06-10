<?php

use App\Models\User;
use App\Services\Billing\InsufficientBalanceException;
use App\Services\Billing\WalletService;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public User $user;

    public string $adjustAmount = '';

    public string $adjustType = 'credit';

    public string $adjustNote = '';

    public function toggleRole()
    {
        if ($this->user->id === auth()->id()) {
            $this->addError('role', "You can't change your own role.");

            return;
        }

        $this->user->update(['role' => $this->user->isAdmin() ? 'client' : 'admin']);
    }

    public function adjustBalance(WalletService $wallet)
    {
        $this->validate([
            'adjustAmount' => 'required|numeric|min:0.01',
            'adjustType' => 'required|in:credit,debit',
            'adjustNote' => 'required|string|max:200',
        ]);

        try {
            $amount = (float) $this->adjustAmount;
            $note = "Admin adjustment: {$this->adjustNote}";

            $this->adjustType === 'credit'
                ? $wallet->credit($this->user, $amount, $note)
                : $wallet->debit($this->user, $amount, $note);
        } catch (InsufficientBalanceException) {
            $this->addError('adjustAmount', 'Debit exceeds user balance.');

            return;
        }

        $this->reset('adjustAmount', 'adjustNote');
        $this->user->refresh();
    }

    public function render()
    {
        return $this->view([
            'orders' => $this->user->orders()->with('package')->latest()->get(),
            'transactions' => $this->user->transactions()->latest()->take(15)->get(),
        ]);
    }
};
?>

<div class="space-y-8">
    <a href="{{ route('admin.users') }}" wire:navigate class="font-mono text-xs font-bold uppercase underline decoration-2">← All users</a>

    <div class="card p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold uppercase">{{ $user->name }}</h1>
                <p class="font-mono text-xs text-ash">{{ $user->email }} · joined {{ $user->created_at->format('d M Y') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="badge {{ $user->isAdmin() ? 'bg-signal text-paper' : 'bg-lilac' }}">{{ $user->role }}</span>
                <button wire:click="toggleRole" wire:confirm="Change this user's role?" class="btn btn-sm">{{ $user->isAdmin() ? 'Demote to client' : 'Promote to admin' }}</button>
            </div>
        </div>
        @error('role') <p class="mt-2 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-8 lg:grid-cols-2">
        <div class="space-y-6">
            <div class="card bg-acid p-6">
                <p class="label">Wallet balance</p>
                <p class="text-4xl font-bold">{{ \App\Support\Money::format($user->balance) }}</p>
            </div>

            <form wire:submit="adjustBalance" class="card space-y-4 p-6">
                <h2 class="text-lg font-bold uppercase">Adjust balance</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Type</label>
                        <select class="input" wire:model="adjustType">
                            <option value="credit">Credit (+)</option>
                            <option value="debit">Debit (−)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Amount</label>
                        <input class="input" type="number" step="0.01" min="0.01" wire:model="adjustAmount">
                        @error('adjustAmount') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="label">Reason (shown in ledger)</label>
                    <input class="input" type="text" wire:model="adjustNote" placeholder="compensation, correction…">
                    @error('adjustNote') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-ink">Apply</button>
            </form>

            <div class="card-flat p-6">
                <h2 class="mb-3 text-lg font-bold uppercase">Recent transactions</h2>
                <div class="space-y-2 font-mono text-xs">
                    @forelse ($transactions as $tx)
                        <div class="flex items-center justify-between gap-2 border-b-2 border-ink/10 pb-2">
                            <span class="text-ash">{{ $tx->created_at->format('d M y') }}</span>
                            <span class="flex-1 truncate px-2">{{ $tx->description }}</span>
                            <span class="font-bold {{ $tx->type === 'credit' ? 'text-acid-dark' : 'text-signal' }}">{{ $tx->type === 'credit' ? '+' : '−' }}{{ \App\Support\Money::format($tx->amount) }}</span>
                        </div>
                    @empty
                        <p class="text-ash">No transactions.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <h2 class="mb-4 text-xl font-bold uppercase">Services</h2>
            <table class="table-brutal">
                <thead>
                    <tr><th>Service</th><th>Package</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="font-bold">{{ $order->name }}</td>
                            <td>{{ $order->package->name }}</td>
                            <td><x-status-badge :status="$order->status->value" /></td>
                            <td><a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="btn btn-sm">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center font-mono text-ash">No services.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
