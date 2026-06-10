<?php

namespace App\Services\Billing;

use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Package;
use App\Models\PackagePrice;
use App\Models\Setting;
use App\Models\User;
use App\Services\Provisioning\DriverManager;
use App\Services\Provisioning\ProvisioningException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingService
{
    public function __construct(protected WalletService $wallet)
    {
    }

    /**
     * Create a pending order plus its first invoice.
     */
    public function checkout(User $user, Package $package, PackagePrice $price, string $serverName): Invoice
    {
        return DB::transaction(function () use ($user, $package, $price, $serverName) {
            $order = Order::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'name' => $serverName,
                'status' => OrderStatus::Pending,
                'cycle' => $price->cycle,
                'price' => $price->price,
                'setup_fee' => $price->setup_fee,
            ]);

            $items = [[
                'description' => "{$package->name} — {$price->cycle->label()}",
                'amount' => (float) $price->price,
            ]];

            if ((float) $price->setup_fee > 0) {
                $items[] = ['description' => 'Setup fee', 'amount' => (float) $price->setup_fee];
            }

            return Invoice::create([
                'number' => Invoice::nextNumber(),
                'user_id' => $user->id,
                'order_id' => $order->id,
                'type' => 'order',
                'status' => InvoiceStatus::Unpaid,
                'items' => $items,
                'total' => (float) $price->price + (float) $price->setup_fee,
                'due_date' => now()->addDays(3),
            ]);
        });
    }

    /**
     * Pay an invoice using the user's wallet balance.
     */
    public function payWithBalance(Invoice $invoice): void
    {
        if (! $invoice->isUnpaid()) {
            throw new \LogicException('Invoice is not payable.');
        }

        DB::transaction(function () use ($invoice) {
            $this->wallet->debit($invoice->user, (float) $invoice->total, "Payment for invoice {$invoice->number}", $invoice);
            $this->markPaid($invoice, 'balance');
        });
    }

    /**
     * Mark an invoice paid and apply its effect (provision or renew).
     */
    public function markPaid(Invoice $invoice, string $method): void
    {
        $invoice->update([
            'status' => InvoiceStatus::Paid,
            'payment_method' => $method,
            'paid_at' => now(),
        ]);

        $order = $invoice->order;

        if (! $order) {
            return;
        }

        if ($invoice->type === 'order') {
            $this->provision($order);
        } elseif ($invoice->type === 'renewal') {
            $this->applyRenewal($order);
        }
    }

    /**
     * Provision the service behind an order via its driver.
     */
    public function provision(Order $order): void
    {
        $order->update(['status' => OrderStatus::Provisioning, 'provision_error' => null]);

        try {
            $result = DriverManager::driver($order->package->driver)->create($order);
        } catch (ProvisioningException $e) {
            Log::error('Provisioning failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            $order->update(['status' => OrderStatus::Failed, 'provision_error' => $e->getMessage()]);

            return;
        }

        $order->update([
            'status' => OrderStatus::Active,
            'external_id' => $result['external_id'] ?? null,
            'external_user_id' => $result['external_user_id'] ?? $order->external_user_id,
            'provision_data' => $result['data'] ?? null,
            'due_date' => $order->cycle->extend(now()),
            'last_renewed_at' => now(),
        ]);
    }

    /** Retry provisioning for a failed order. */
    public function retryProvision(Order $order): void
    {
        if ($order->status !== OrderStatus::Failed) {
            throw new \LogicException('Only failed orders can be re-provisioned.');
        }

        $this->provision($order);
    }

    protected function applyRenewal(Order $order): void
    {
        $base = ($order->due_date && $order->due_date->isFuture()) ? $order->due_date->copy() : now();

        $order->update([
            'due_date' => $order->cycle->extend($base),
            'last_renewed_at' => now(),
        ]);

        if ($order->status === OrderStatus::Suspended) {
            $this->unsuspend($order);
        }
    }

    /**
     * Create the renewal invoice for an order if one isn't already open.
     */
    public function issueRenewalInvoice(Order $order): ?Invoice
    {
        if (! $order->cycle->isRecurring() || $order->due_date === null) {
            return null;
        }

        $existing = $order->invoices()
            ->where('type', 'renewal')
            ->where('status', InvoiceStatus::Unpaid->value)
            ->exists();

        if ($existing) {
            return null;
        }

        return Invoice::create([
            'number' => Invoice::nextNumber(),
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'type' => 'renewal',
            'status' => InvoiceStatus::Unpaid,
            'items' => [[
                'description' => "Renewal: {$order->name} ({$order->cycle->label()})",
                'amount' => (float) $order->price,
            ]],
            'total' => (float) $order->price,
            'due_date' => $order->due_date,
        ]);
    }

    public function suspend(Order $order, string $reason = 'overdue'): void
    {
        DriverManager::driver($order->package->driver)->suspend($order);
        $order->update(['status' => OrderStatus::Suspended, 'suspended_at' => now()]);
        Log::info('Order suspended', ['order' => $order->id, 'reason' => $reason]);
    }

    public function unsuspend(Order $order): void
    {
        DriverManager::driver($order->package->driver)->unsuspend($order);
        $order->update(['status' => OrderStatus::Active, 'suspended_at' => null]);
    }

    public function terminate(Order $order): void
    {
        if ($order->external_id) {
            DriverManager::driver($order->package->driver)->terminate($order);
        }

        $order->update(['status' => OrderStatus::Terminated, 'terminated_at' => now()]);

        $order->invoices()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->update(['status' => InvoiceStatus::Cancelled->value]);
    }

    /** Cancel a pending (never provisioned) order. */
    public function cancel(Order $order): void
    {
        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
            throw new \LogicException('Only pending or failed orders can be cancelled.');
        }

        $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        $order->invoices()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->update(['status' => InvoiceStatus::Cancelled->value]);
    }

    /**
     * Daily billing tick: issue renewals, suspend overdue, terminate long-suspended.
     *
     * @return array{renewals: int, suspended: int, terminated: int}
     */
    public function run(): array
    {
        $leadDays = (int) Setting::get('billing.renewal_lead_days', 7);
        $graceDays = (int) Setting::get('billing.grace_days', 2);
        $terminateAfter = (int) Setting::get('billing.terminate_after_days', 7);

        $stats = ['renewals' => 0, 'suspended' => 0, 'terminated' => 0];

        // 1. Issue renewal invoices ahead of the due date.
        Order::query()
            ->where('status', OrderStatus::Active->value)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays($leadDays))
            ->each(function (Order $order) use (&$stats) {
                if ($this->issueRenewalInvoice($order)) {
                    $stats['renewals']++;
                }
            });

        // 2. Suspend overdue active orders past grace.
        Order::query()
            ->where('status', OrderStatus::Active->value)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->subDays($graceDays))
            ->each(function (Order $order) use (&$stats) {
                try {
                    $this->suspend($order);
                    $stats['suspended']++;
                } catch (ProvisioningException $e) {
                    Log::error('Auto-suspend failed', ['order' => $order->id, 'error' => $e->getMessage()]);
                }
            });

        // 3. Terminate orders suspended longer than the cutoff.
        Order::query()
            ->where('status', OrderStatus::Suspended->value)
            ->whereNotNull('suspended_at')
            ->where('suspended_at', '<', now()->subDays($terminateAfter))
            ->each(function (Order $order) use (&$stats) {
                try {
                    $this->terminate($order);
                    $stats['terminated']++;
                } catch (ProvisioningException $e) {
                    Log::error('Auto-terminate failed', ['order' => $order->id, 'error' => $e->getMessage()]);
                }
            });

        return $stats;
    }
}
