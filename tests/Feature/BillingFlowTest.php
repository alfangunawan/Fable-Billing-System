<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\InsufficientBalanceException;
use App\Services\Billing\WalletService;
use App\Services\Provisioning\DriverManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeDriver;
use Tests\TestCase;

class BillingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        FakeDriver::reset();
        DriverManager::register('fake', FakeDriver::class);

        $this->user = User::factory()->create(['balance' => 100000]);

        $category = Category::create(['name' => 'Test', 'slug' => 'test']);
        $this->package = Package::create([
            'category_id' => $category->id,
            'name' => 'Test Package',
            'slug' => 'test-package',
            'driver' => 'fake',
            'status' => 'active',
        ]);
        $this->package->prices()->create(['cycle' => 'monthly', 'price' => 50000, 'setup_fee' => 10000]);
    }

    public function test_guest_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Fable Billing');
        $this->get('/register')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_area_requires_admin_role(): void
    {
        $this->actingAs($this->user)->get('/admin')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_checkout_creates_order_and_invoice(): void
    {
        $billing = app(BillingService::class);
        $price = $this->package->prices()->first();

        $invoice = $billing->checkout($this->user, $this->package, $price, 'my-server');

        $this->assertEquals(60000.0, (float) $invoice->total);
        $this->assertEquals(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertEquals(OrderStatus::Pending, $invoice->order->status);
    }

    public function test_paying_invoice_with_balance_provisions_order(): void
    {
        $billing = app(BillingService::class);
        $price = $this->package->prices()->first();
        $invoice = $billing->checkout($this->user, $this->package, $price, 'my-server');

        $billing->payWithBalance($invoice);

        $invoice->refresh();
        $order = $invoice->order->refresh();
        $this->user->refresh();

        $this->assertEquals(InvoiceStatus::Paid, $invoice->status);
        $this->assertEquals(OrderStatus::Active, $order->status);
        $this->assertEquals('999', $order->external_id);
        $this->assertEquals(40000.0, (float) $this->user->balance);
        $this->assertNotNull($order->due_date);
        $this->assertContains(['create', $order->id], FakeDriver::$calls);
    }

    public function test_insufficient_balance_blocks_payment(): void
    {
        $this->user->forceFill(['balance' => 10])->save();

        $billing = app(BillingService::class);
        $invoice = $billing->checkout($this->user, $this->package, $this->package->prices()->first(), 'srv');

        $this->expectException(InsufficientBalanceException::class);
        $billing->payWithBalance($invoice);

        $this->assertEquals(InvoiceStatus::Unpaid, $invoice->refresh()->status);
    }

    public function test_failed_provisioning_marks_order_failed(): void
    {
        FakeDriver::$failCreate = true;

        $billing = app(BillingService::class);
        $invoice = $billing->checkout($this->user, $this->package, $this->package->prices()->first(), 'srv');
        $billing->payWithBalance($invoice);

        $order = $invoice->order->refresh();
        $this->assertEquals(OrderStatus::Failed, $order->status);
        $this->assertEquals('Fake failure', $order->provision_error);
    }

    public function test_billing_run_issues_renewals_suspends_and_terminates(): void
    {
        $billing = app(BillingService::class);

        // Active order due in 3 days → renewal invoice expected (lead 7 days).
        $invoice = $billing->checkout($this->user, $this->package, $this->package->prices()->first(), 'srv');
        $billing->payWithBalance($invoice);
        $order = $invoice->order->refresh();
        $order->update(['due_date' => now()->addDays(3)]);

        $stats = $billing->run();
        $this->assertEquals(1, $stats['renewals']);
        $this->assertEquals(0, $stats['suspended']);

        // Re-run is idempotent: no duplicate renewal invoice.
        $this->assertEquals(0, $billing->run()['renewals']);

        // Overdue past grace (2 days) → suspended.
        $order->update(['due_date' => now()->subDays(3)]);
        $stats = $billing->run();
        $this->assertEquals(1, $stats['suspended']);
        $this->assertEquals(OrderStatus::Suspended, $order->refresh()->status);

        // Suspended longer than cutoff (7 days) → terminated, invoices voided.
        $order->update(['suspended_at' => now()->subDays(8)]);
        $stats = $billing->run();
        $this->assertEquals(1, $stats['terminated']);
        $this->assertEquals(OrderStatus::Terminated, $order->refresh()->status);
        $this->assertEquals(0, $order->invoices()->where('status', 'unpaid')->count());
        $this->assertContains(['terminate', $order->id], FakeDriver::$calls);
    }

    public function test_paying_renewal_extends_due_date_and_unsuspends(): void
    {
        $billing = app(BillingService::class);
        $this->user->forceFill(['balance' => 200000])->save();

        $invoice = $billing->checkout($this->user, $this->package, $this->package->prices()->first(), 'srv');
        $billing->payWithBalance($invoice);
        $order = $invoice->order->refresh();

        $order->update(['due_date' => now()->subDays(3), 'status' => OrderStatus::Suspended, 'suspended_at' => now()]);

        $renewal = $billing->issueRenewalInvoice($order);
        $this->assertNotNull($renewal);

        $billing->payWithBalance($renewal);

        $order->refresh();
        $this->assertEquals(OrderStatus::Active, $order->status);
        $this->assertTrue($order->due_date->isFuture());
        $this->assertContains(['unsuspend', $order->id], FakeDriver::$calls);
    }

    public function test_wallet_ledger_records_balance_after(): void
    {
        $wallet = app(WalletService::class);

        $tx = $wallet->credit($this->user, 25000, 'Top up');
        $this->assertEquals(125000.0, (float) $tx->balance_after);

        $tx = $wallet->debit($this->user, 5000, 'Fee');
        $this->assertEquals(120000.0, (float) $tx->balance_after);
    }
}
