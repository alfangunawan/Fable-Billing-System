<?php

use App\Models\Package;
use App\Models\PackagePrice;
use App\Services\Billing\BillingService;
use Livewire\Component;

new class extends Component
{
    public Package $package;

    public ?int $priceId = null;

    public string $serverName = '';

    public function mount()
    {
        abort_unless($this->package->status === 'active', 404);
        $this->priceId = $this->package->activePrices()->orderBy('price')->first()?->id;
    }

    public function checkout(BillingService $billing)
    {
        $this->validate([
            'serverName' => 'required|string|min:3|max:60',
            'priceId' => 'required|integer',
        ]);

        if (! $this->package->inStock()) {
            $this->addError('serverName', 'This package is out of stock.');

            return;
        }

        $price = PackagePrice::query()
            ->where('package_id', $this->package->id)
            ->where('is_active', true)
            ->findOrFail($this->priceId);

        $invoice = $billing->checkout(auth()->user(), $this->package, $price, $this->serverName);

        return $this->redirect(route('invoices.show', $invoice), navigate: true);
    }

    public function render()
    {
        return $this->view([
            'prices' => $this->package->activePrices()->get(),
            'selected' => $this->priceId ? PackagePrice::find($this->priceId) : null,
        ]);
    }
};
?>

<div class="mx-auto max-w-3xl space-y-8">
    <a href="{{ route('store') }}" wire:navigate class="font-mono text-xs font-bold uppercase underline decoration-2 underline-offset-2">← Back to store</a>

    <div class="card p-8">
        <span class="badge bg-lilac">{{ $package->category->name }}</span>
        <h1 class="mt-3 text-3xl font-bold uppercase">{{ $package->name }}</h1>
        @if ($package->summary)
            <p class="mt-1 font-mono text-sm text-ash">{{ $package->summary }}</p>
        @endif

        @if ($package->description)
            <div class="mt-4 border-t-2 border-ink/10 pt-4 text-sm whitespace-pre-line">{{ $package->description }}</div>
        @endif

        @if ($package->features)
            <ul class="mt-4 grid gap-1 font-mono text-xs sm:grid-cols-2">
                @foreach ($package->features as $feature)
                    <li class="flex items-start gap-2"><span class="font-bold text-acid-dark">■</span>{{ $feature }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <form wire:submit="checkout" class="card space-y-6 p-8">
        <h2 class="text-xl font-bold uppercase">Configure_</h2>

        <div>
            <label class="label">Billing cycle</label>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($prices as $price)
                    <label class="flex cursor-pointer items-center justify-between gap-2 border-2 border-ink p-3 {{ $priceId === $price->id ? 'bg-acid shadow-brutal-sm' : 'bg-white hover:bg-bone' }}">
                        <input type="radio" wire:model.live="priceId" value="{{ $price->id }}" class="hidden">
                        <span class="font-bold uppercase">{{ $price->cycle->label() }}</span>
                        <span class="text-right font-mono text-sm">
                            <span class="font-bold">{{ \App\Support\Money::format($price->price) }}</span>
                            @if ((float) $price->setup_fee > 0)
                                <br><span class="text-xs text-ash">+ {{ \App\Support\Money::format($price->setup_fee) }} setup</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            @error('priceId') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label" for="serverName">Service name</label>
            <input class="input" type="text" id="serverName" wire:model="serverName" placeholder="my-awesome-server">
            @error('serverName') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t-2 border-ink pt-4">
            <div>
                <p class="label">Due today</p>
                <p class="text-3xl font-bold">
                    {{ \App\Support\Money::format($selected ? ((float) $selected->price + (float) $selected->setup_fee) : 0) }}
                </p>
            </div>
            <button type="submit" class="btn btn-acid" wire:loading.attr="disabled">
                <span wire:loading.remove>Place order →</span>
                <span wire:loading>Placing…</span>
            </button>
        </div>
    </form>
</div>
