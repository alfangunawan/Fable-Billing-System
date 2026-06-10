<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@fable.test'],
            ['name' => 'Fable Admin', 'password' => Hash::make('password'), 'role' => 'admin'],
        );

        User::query()->updateOrCreate(
            ['email' => 'client@fable.test'],
            ['name' => 'Demo Client', 'password' => Hash::make('password'), 'role' => 'client', 'balance' => 500000],
        );

        Setting::set('billing.currency', 'IDR');
        Setting::set('billing.renewal_lead_days', 7);
        Setting::set('billing.grace_days', 2);
        Setting::set('billing.terminate_after_days', 7);

        $category = Category::query()->updateOrCreate(
            ['slug' => 'minecraft'],
            ['name' => 'Minecraft Servers', 'description' => 'Instant-deploy Minecraft hosting', 'sort_order' => 1],
        );

        $tiers = [
            ['Coal — 2GB', 'coal-2gb', '2 GB RAM · 10 GB NVMe', 2048, 10240, 100, 35000, 1],
            ['Iron — 4GB', 'iron-4gb', '4 GB RAM · 20 GB NVMe', 4096, 20480, 200, 65000, 2],
            ['Diamond — 8GB', 'diamond-8gb', '8 GB RAM · 40 GB NVMe', 8192, 40960, 400, 120000, 3],
        ];

        foreach ($tiers as [$name, $slug, $summary, $memory, $disk, $cpu, $monthly, $sort]) {
            $package = Package::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'summary' => $summary,
                    'description' => "Instant-deploy Minecraft server. {$summary}. DDoS protection and daily backups included.",
                    'features' => [
                        ($memory / 1024).' GB DDR5 RAM',
                        ($disk / 1024).' GB NVMe storage',
                        ($cpu / 100).' vCPU cores',
                        'DDoS protection',
                        'Automatic backups',
                        'Full panel access',
                    ],
                    'driver' => 'pterodactyl',
                    'status' => 'active',
                    'sort_order' => $sort,
                    'config' => [
                        // Fill in real nest/egg/location IDs from your panel in admin → packages.
                        'nest_id' => 1,
                        'egg_id' => 1,
                        'location_ids' => [1],
                        'memory' => $memory,
                        'swap' => 0,
                        'disk' => $disk,
                        'io' => 500,
                        'cpu' => $cpu,
                        'databases' => 1,
                        'backups' => 2,
                        'allocations' => 1,
                        'environment' => [],
                    ],
                ],
            );

            $package->prices()->updateOrCreate(
                ['cycle' => 'monthly'],
                ['price' => $monthly, 'setup_fee' => 0, 'is_active' => true],
            );

            $package->prices()->updateOrCreate(
                ['cycle' => 'quarterly'],
                ['price' => (int) round($monthly * 3 * 0.9), 'setup_fee' => 0, 'is_active' => true],
            );
        }
    }
}
