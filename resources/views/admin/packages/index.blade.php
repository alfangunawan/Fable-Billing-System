<?php

use App\Models\Category;
use App\Models\Package;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public string $name = '';

    public ?int $categoryId = null;

    public function create()
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'categoryId' => 'required|exists:categories,id',
        ]);

        $slug = Str::slug($this->name);

        if (Package::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $package = Package::create([
            'category_id' => $this->categoryId,
            'name' => $this->name,
            'slug' => $slug,
            'status' => 'hidden',
        ]);

        return $this->redirect(route('admin.packages.edit', $package), navigate: true);
    }

    public function render()
    {
        return $this->view([
            'packages' => Package::with('category')->withCount('orders')->orderBy('category_id')->orderBy('sort_order')->get(),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }
};
?>

<div class="space-y-8">
    <h1 class="text-3xl font-bold uppercase">Packages_</h1>

    <form wire:submit="create" class="card flex flex-wrap items-end gap-4 p-6">
        <div class="min-w-48 flex-1">
            <label class="label">New package name</label>
            <input class="input" type="text" wire:model="name" placeholder="Iron — 2GB">
            @error('name') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>
        <div class="min-w-48">
            <label class="label">Category</label>
            <select class="input" wire:model="categoryId">
                <option value="">— pick —</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            @error('categoryId') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn btn-acid">Create →</button>
    </form>

    <table class="table-brutal">
        <thead>
            <tr><th>Package</th><th>Category</th><th>Driver</th><th>Status</th><th>Orders</th><th>Stock</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($packages as $package)
                <tr>
                    <td class="font-bold">{{ $package->name }}</td>
                    <td>{{ $package->category->name }}</td>
                    <td class="font-mono text-xs">{{ $package->driver }}</td>
                    <td><x-status-badge :status="$package->status" /></td>
                    <td class="font-mono">{{ $package->orders_count }}</td>
                    <td class="font-mono">{{ $package->stock ?? '∞' }}</td>
                    <td><a href="{{ route('admin.packages.edit', $package) }}" wire:navigate class="btn btn-sm">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center font-mono text-ash">No packages yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
