<?php

use App\Models\Category;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->with(['packages' => fn ($q) => $q->where('status', 'active')->with('prices')])
                ->get()
                ->filter(fn ($category) => $category->packages->isNotEmpty()),
        ]);
    }
};
?>

<div class="space-y-10">
    <div>
        <h1 class="text-4xl font-bold uppercase">Store_</h1>
        <p class="font-mono text-sm text-ash">Pick a package. Pay. Deployed in seconds.</p>
    </div>

    @forelse ($categories as $category)
        <section>
            <div class="mb-4 flex items-center gap-3">
                <h2 class="border-2 border-ink bg-ink px-3 py-1 text-lg font-bold uppercase text-acid shadow-brutal-sm">{{ $category->name }}</h2>
                @if ($category->description)
                    <span class="font-mono text-xs text-ash">{{ $category->description }}</span>
                @endif
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($category->packages as $package)
                    @php $cheapest = $package->prices->where('is_active', true)->sortBy('price')->first(); @endphp
                    <div class="card flex flex-col p-6 transition-transform hover:-translate-y-1">
                        <h3 class="text-xl font-bold uppercase">{{ $package->name }}</h3>
                        @if ($package->summary)
                            <p class="mt-1 font-mono text-xs text-ash">{{ $package->summary }}</p>
                        @endif

                        @if ($package->features)
                            <ul class="mt-4 space-y-1 font-mono text-xs">
                                @foreach ($package->features as $feature)
                                    <li class="flex items-start gap-2"><span class="font-bold text-acid-dark">■</span>{{ $feature }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="mt-auto pt-6">
                            <div class="mb-3 flex items-baseline gap-1">
                                @if ($cheapest)
                                    <span class="text-2xl font-bold">{{ \App\Support\Money::format($cheapest->price) }}</span>
                                    <span class="font-mono text-xs text-ash">{{ $cheapest->cycle->shortLabel() }}</span>
                                @else
                                    <span class="font-mono text-sm text-ash">No pricing</span>
                                @endif
                            </div>

                            @if ($package->inStock())
                                <a href="{{ route('store.show', $package) }}" wire:navigate class="btn btn-acid w-full">Configure →</a>
                            @else
                                <button class="btn w-full" disabled>Out of stock</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="card-flat p-12 text-center font-mono text-sm text-ash">Store is empty. Check back soon.</div>
    @endforelse
</div>
