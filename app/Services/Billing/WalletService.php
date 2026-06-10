<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(User $user, float $amount, string $description, ?Invoice $invoice = null): Transaction
    {
        return $this->apply($user, 'credit', $amount, $description, $invoice);
    }

    /** @throws InsufficientBalanceException */
    public function debit(User $user, float $amount, string $description, ?Invoice $invoice = null): Transaction
    {
        return $this->apply($user, 'debit', $amount, $description, $invoice);
    }

    protected function apply(User $user, string $type, float $amount, string $description, ?Invoice $invoice): Transaction
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Amount must be positive.');
        }

        return DB::transaction(function () use ($user, $type, $amount, $description, $invoice) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            $newBalance = $type === 'credit'
                ? (float) $locked->balance + $amount
                : (float) $locked->balance - $amount;

            if ($newBalance < 0) {
                throw new InsufficientBalanceException('Insufficient wallet balance.');
            }

            $locked->forceFill(['balance' => $newBalance])->save();
            $user->refresh();

            return Transaction::create([
                'user_id' => $locked->id,
                'invoice_id' => $invoice?->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'description' => $description,
            ]);
        });
    }
}
