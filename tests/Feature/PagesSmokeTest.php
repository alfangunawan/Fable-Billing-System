<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Provisioning\DriverManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeDriver;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        FakeDriver::reset();
        DriverManager::register('fake', FakeDriver::class);
    }

    public function test_all_client_pages_render(): void
    {
        $client = User::where('email', 'client@fable.test')->first();

        // Create a real order + invoice so detail pages have data.
        $package = \App\Models\Package::first();
        $package->update(['driver' => 'fake']);
        $invoice = app(BillingService::class)->checkout($client, $package, $package->prices()->first(), 'smoke-server');
        app(BillingService::class)->payWithBalance($invoice);
        $order = $invoice->order;

        $this->actingAs($client);

        foreach ([
            '/dashboard',
            '/store',
            '/store/'.$package->slug,
            '/services',
            '/services/'.$order->uuid,
            '/invoices',
            '/invoices/'.$invoice->number,
            '/wallet',
            '/profile',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_all_admin_pages_render(): void
    {
        $admin = User::where('email', 'admin@fable.test')->first();
        $client = User::where('email', 'client@fable.test')->first();
        $package = \App\Models\Package::first();
        $package->update(['driver' => 'fake']);

        $invoice = app(BillingService::class)->checkout($client, $package, $package->prices()->first(), 'smoke-server');
        $order = $invoice->order;

        $this->actingAs($admin);

        foreach ([
            '/admin',
            '/admin/categories',
            '/admin/packages',
            '/admin/packages/'.$package->id.'/edit',
            '/admin/orders',
            '/admin/orders/'.$order->id,
            '/admin/invoices',
            '/admin/deposits',
            '/admin/users',
            '/admin/users/'.$client->id,
            '/admin/settings',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
};
