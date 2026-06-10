<?php

use App\Enums\DepositStatus;
use App\Models\Deposit;
use App\Services\Billing\WalletService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] class extends Component
{
    use WithPagination;

    public function approve(WalletService $wallet, int $depositId)
    {
        DB::transaction(function () use ($wallet, $depositId) {
            $deposit = Deposit::query()->lockForUpdate()->findOrFail($depositId);

            if ($deposit->status !== DepositStatus::Pending) {
                return;
            }

            $wallet->credit($deposit->user, (float) $deposit->amount, "Deposit #{$deposit->id} approved");
            $deposit->update(['status' => DepositStatus::Approved, 'processed_at' => now()]);
        });
    }

    public function reject(int $depositId)
    {
        Deposit::query()
            ->where('id', $depositId)
            ->where('status', DepositStatus::Pending->value)
            ->update(['status' => DepositStatus::Rejected->value, 'processed_at' => now()]);
    }

    public function render()
    {
        return $this->view([
            'pending' => Deposit::with('user')->where('status', DepositStatus::Pending->value)->oldest()->get(),
            'history' => Deposit::with('user')->where('status', '!=', DepositStatus::Pending->value)->latest()->paginate(15),
        ]);
    }
};
?>

<div class="space-y-8">
    <h1 class="text-3xl font-bold uppercase">Deposits_</h1>

    <div>
        <h2 class="mb-4 text-xl font-bold uppercase">Pending approval</h2>
        @if ($pending->isEmpty())
            <div class="card-flat p-8 text-center font-mono text-sm text-ash">Queue empty. Nice.</div>
        @else
            <div class="space-y-3">
                @foreach ($pending as $deposit)
                    <div class="card flex flex-wrap items-center justify-between gap-4 p-4">
                        <div class="font-mono text-sm">
                            <p class="font-bold">{{ $deposit->user->name }} <span class="text-ash">({{ $deposit->user->email }})</span></p>
                            <p class="text-xs text-ash">{{ $deposit->created_at->format('d M Y H:i') }} · {{ $deposit->notes ?: 'no note' }}</p>
                        </div>
                        <span class="text-2xl font-bold">{{ \App\Support\Money::format($deposit->amount) }}</span>
                        <div class="flex gap-2">
                            <button wire:click="approve({{ $deposit->id }})" wire:confirm="Approve and credit {{ \App\Support\Money::format($deposit->amount) }} to {{ $deposit->user->email }}?" class="btn btn-acid">Approve</button>
                            <button wire:click="reject({{ $deposit->id }})" wire:confirm="Reject this deposit request?" class="btn btn-signal">Reject</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div>
        <h2 class="mb-4 text-xl font-bold uppercase">History</h2>
        <table class="table-brutal">
            <thead>
                <tr><th>Date</th><th>Client</th><th>Amount</th><th>Status</th><th>Processed</th></tr>
            </thead>
            <tbody class="font-mono text-xs">
                @forelse ($history as $deposit)
                    <tr>
                        <td>{{ $deposit->created_at->format('d M Y') }}</td>
                        <td>{{ $deposit->user->email }}</td>
                        <td class="font-bold">{{ \App\Support\Money::format($deposit->amount) }}</td>
                        <td><x-status-badge :status="$deposit->status->value" /></td>
                        <td>{{ $deposit->processed_at?->format('d M Y H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-ash">No processed deposits.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $history->links() }}</div>
    </div>
</div>
