<?php

use App\Enums\BillingCycle;
use App\Models\Category;
use App\Models\Package;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public Package $package;

    public string $name = '';

    public ?int $categoryId = null;

    public string $summary = '';

    public string $description = '';

    public string $features = '';

    public string $status = 'active';

    public ?int $stock = null;

    public int $sort_order = 0;

    /** @var array<int, array{id: ?int, cycle: string, price: string, setup_fee: string, is_active: bool}> */
    public array $prices = [];

    public array $config = [];

    public string $environmentJson = '';

    public string $locationIds = '';

    public string $portRange = '';

    public function mount()
    {
        $this->name = $this->package->name;
        $this->categoryId = $this->package->category_id;
        $this->summary = (string) $this->package->summary;
        $this->description = (string) $this->package->description;
        $this->features = implode("\n", $this->package->features ?? []);
        $this->status = $this->package->status;
        $this->stock = $this->package->stock;
        $this->sort_order = $this->package->sort_order;

        $this->prices = $this->package->prices()->get()->map(fn ($price) => [
            'id' => $price->id,
            'cycle' => $price->cycle->value,
            'price' => (string) $price->price,
            'setup_fee' => (string) $price->setup_fee,
            'is_active' => $price->is_active,
        ])->all();

        $config = $this->package->config ?? [];
        $this->config = [
            'nest_id' => data_get($config, 'nest_id', ''),
            'egg_id' => data_get($config, 'egg_id', ''),
            'docker_image' => data_get($config, 'docker_image', ''),
            'startup' => data_get($config, 'startup', ''),
            'memory' => data_get($config, 'memory', 1024),
            'swap' => data_get($config, 'swap', 0),
            'disk' => data_get($config, 'disk', 5120),
            'io' => data_get($config, 'io', 500),
            'cpu' => data_get($config, 'cpu', 100),
            'databases' => data_get($config, 'databases', 0),
            'backups' => data_get($config, 'backups', 0),
            'allocations' => data_get($config, 'allocations', 1),
            'dedicated_ip' => (bool) data_get($config, 'dedicated_ip', false),
        ];
        $this->environmentJson = json_encode(data_get($config, 'environment', (object) []), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->locationIds = implode(',', (array) data_get($config, 'location_ids', []));
        $this->portRange = implode(',', (array) data_get($config, 'port_range', []));
    }

    public function addPrice()
    {
        $this->prices[] = ['id' => null, 'cycle' => 'monthly', 'price' => '0', 'setup_fee' => '0', 'is_active' => true];
    }

    public function removePrice(int $index)
    {
        unset($this->prices[$index]);
        $this->prices = array_values($this->prices);
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'categoryId' => 'required|exists:categories,id',
            'status' => 'required|in:active,hidden,disabled',
            'stock' => 'nullable|integer|min:0',
            'prices.*.cycle' => 'required|in:monthly,quarterly,semi_annual,annual,one_time',
            'prices.*.price' => 'required|numeric|min:0',
            'prices.*.setup_fee' => 'required|numeric|min:0',
        ]);

        $cycles = array_column($this->prices, 'cycle');

        if (count($cycles) !== count(array_unique($cycles))) {
            $this->addError('prices', 'Each billing cycle may only appear once.');

            return;
        }

        $environment = json_decode($this->environmentJson ?: '{}', true);

        if (! is_array($environment)) {
            $this->addError('environmentJson', 'Environment must be valid JSON object ({"VAR": "value"}).');

            return;
        }

        $this->package->update([
            'name' => $this->name,
            'category_id' => $this->categoryId,
            'summary' => $this->summary ?: null,
            'description' => $this->description ?: null,
            'features' => array_values(array_filter(array_map('trim', explode("\n", $this->features)))),
            'status' => $this->status,
            'stock' => $this->stock,
            'sort_order' => $this->sort_order,
            'config' => array_merge($this->config, [
                'nest_id' => (int) $this->config['nest_id'] ?: null,
                'egg_id' => (int) $this->config['egg_id'] ?: null,
                'environment' => $environment,
                'location_ids' => array_values(array_filter(array_map('intval', explode(',', $this->locationIds)))),
                'port_range' => array_values(array_filter(array_map('trim', explode(',', $this->portRange)))),
            ]),
        ]);

        $keepIds = [];

        foreach ($this->prices as $row) {
            $price = $this->package->prices()->updateOrCreate(
                ['id' => $row['id']],
                [
                    'cycle' => $row['cycle'],
                    'price' => (float) $row['price'],
                    'setup_fee' => (float) $row['setup_fee'],
                    'is_active' => (bool) $row['is_active'],
                ],
            );
            $keepIds[] = $price->id;
        }

        $this->package->prices()->whereNotIn('id', $keepIds)->delete();

        session()->flash('saved', true);

        return $this->redirect(route('admin.packages.edit', $this->package), navigate: true);
    }

    public function render()
    {
        return $this->view([
            'categories' => Category::orderBy('sort_order')->get(),
            'cycles' => BillingCycle::cases(),
        ]);
    }
};
?>

<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-bold uppercase">Edit: {{ $package->name }}_</h1>
        <a href="{{ route('admin.packages') }}" wire:navigate class="font-mono text-xs font-bold uppercase underline decoration-2">← All packages</a>
    </div>

    @if (session('saved'))
        <div class="card border-acid-dark bg-acid p-4 font-bold uppercase">✓ Package saved.</div>
    @endif

    <form wire:submit="save" class="space-y-8">
        <div class="card space-y-4 p-6">
            <h2 class="text-lg font-bold uppercase">Basics</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Name</label>
                    <input class="input" type="text" wire:model="name">
                    @error('name') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Category</label>
                    <select class="input" wire:model="categoryId">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Summary (one line)</label>
                <input class="input" type="text" wire:model="summary" placeholder="2 GB RAM · 20 GB NVMe · 1 backup">
            </div>

            <div>
                <label class="label">Description</label>
                <textarea class="input" rows="4" wire:model="description"></textarea>
            </div>

            <div>
                <label class="label">Features (one per line)</label>
                <textarea class="input" rows="4" wire:model="features" placeholder="2 GB DDR5 RAM&#10;20 GB NVMe storage&#10;DDoS protection"></textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label">Status</label>
                    <select class="input" wire:model="status">
                        <option value="active">Active (visible)</option>
                        <option value="hidden">Hidden</option>
                        <option value="disabled">Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="label">Stock (empty = unlimited)</label>
                    <input class="input" type="number" min="0" wire:model="stock">
                </div>
                <div>
                    <label class="label">Sort order</label>
                    <input class="input" type="number" min="0" wire:model="sort_order">
                </div>
            </div>
        </div>

        <div class="card space-y-4 p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold uppercase">Pricing</h2>
                <button type="button" wire:click="addPrice" class="btn btn-sm btn-acid">+ Add cycle</button>
            </div>
            @error('prices') <p class="font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror

            @forelse ($prices as $index => $row)
                <div class="grid items-end gap-3 border-2 border-ink/20 p-3 sm:grid-cols-[1fr_1fr_1fr_auto_auto]" wire:key="price-{{ $index }}">
                    <div>
                        <label class="label">Cycle</label>
                        <select class="input" wire:model="prices.{{ $index }}.cycle">
                            @foreach ($cycles as $cycle)
                                <option value="{{ $cycle->value }}">{{ $cycle->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Price</label>
                        <input class="input" type="number" step="0.01" min="0" wire:model="prices.{{ $index }}.price">
                    </div>
                    <div>
                        <label class="label">Setup fee</label>
                        <input class="input" type="number" step="0.01" min="0" wire:model="prices.{{ $index }}.setup_fee">
                    </div>
                    <label class="flex items-center gap-2 pb-2 font-mono text-xs uppercase">
                        <input type="checkbox" wire:model="prices.{{ $index }}.is_active" class="size-4 accent-ink"> On
                    </label>
                    <button type="button" wire:click="removePrice({{ $index }})" class="btn btn-sm btn-signal">✕</button>
                </div>
            @empty
                <p class="font-mono text-xs text-ash">No pricing yet — package can't be ordered.</p>
            @endforelse
        </div>

        <div class="card space-y-4 p-6">
            <h2 class="text-lg font-bold uppercase">Pterodactyl deployment</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Nest ID</label>
                    <input class="input" type="number" wire:model="config.nest_id">
                </div>
                <div>
                    <label class="label">Egg ID</label>
                    <input class="input" type="number" wire:model="config.egg_id">
                </div>
            </div>

            <div>
                <label class="label">Location IDs (comma-separated)</label>
                <input class="input" type="text" wire:model="locationIds" placeholder="1,2">
            </div>

            <div class="grid gap-4 sm:grid-cols-5">
                @foreach (['memory' => 'Memory (MB)', 'swap' => 'Swap (MB)', 'disk' => 'Disk (MB)', 'io' => 'IO', 'cpu' => 'CPU (%)'] as $key => $label)
                    <div>
                        <label class="label">{{ $label }}</label>
                        <input class="input" type="number" wire:model="config.{{ $key }}">
                    </div>
                @endforeach
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                @foreach (['databases' => 'Databases', 'backups' => 'Backups', 'allocations' => 'Allocations'] as $key => $label)
                    <div>
                        <label class="label">{{ $label }}</label>
                        <input class="input" type="number" min="0" wire:model="config.{{ $key }}">
                    </div>
                @endforeach
                <label class="flex items-center gap-2 pt-6 font-mono text-xs uppercase">
                    <input type="checkbox" wire:model="config.dedicated_ip" class="size-4 accent-ink"> Dedicated IP
                </label>
            </div>

            <div>
                <label class="label">Docker image (empty = egg default)</label>
                <input class="input" type="text" wire:model="config.docker_image">
            </div>

            <div>
                <label class="label">Startup command (empty = egg default)</label>
                <input class="input" type="text" wire:model="config.startup">
            </div>

            <div>
                <label class="label">Environment overrides (JSON, egg defaults used otherwise)</label>
                <textarea class="input" rows="4" wire:model="environmentJson" placeholder='{"SERVER_JARFILE": "server.jar"}'></textarea>
                @error('environmentJson') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Port range (comma-separated, optional)</label>
                <input class="input" type="text" wire:model="portRange" placeholder="25565-25570">
            </div>
        </div>

        <button type="submit" class="btn btn-acid" wire:loading.attr="disabled">
            <span wire:loading.remove>Save package</span>
            <span wire:loading>Saving…</span>
        </button>
    </form>
</div>
