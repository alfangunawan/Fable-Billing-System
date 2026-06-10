<?php

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public function edit(int $id)
    {
        $category = Category::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = (string) $category->description;
        $this->sort_order = $category->sort_order;
        $this->is_active = $category->is_active;
    }

    public function cancelEdit()
    {
        $this->reset('editingId', 'name', 'description', 'sort_order', 'is_active');
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'integer|min:0',
        ]);

        $slug = Str::slug($this->name);

        $this->validate([
            'name' => [Rule::unique('categories', 'slug')->ignore($this->editingId)->where(fn ($q) => $q->where('slug', $slug))],
        ]);

        Category::updateOrCreate(['id' => $this->editingId], [
            'name' => $this->name,
            'slug' => $slug,
            'description' => $this->description ?: null,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ]);

        $this->cancelEdit();
    }

    public function delete(int $id)
    {
        $category = Category::withCount('packages')->findOrFail($id);

        if ($category->packages_count > 0) {
            $this->addError('name', 'Cannot delete a category that still has packages.');

            return;
        }

        $category->delete();
    }

    public function render()
    {
        return $this->view([
            'categories' => Category::withCount('packages')->orderBy('sort_order')->get(),
        ]);
    }
};
?>

<div class="space-y-8">
    <h1 class="text-3xl font-bold uppercase">Categories_</h1>

    <div class="grid gap-8 lg:grid-cols-3">
        <form wire:submit="save" class="card h-fit space-y-4 p-6">
            <h2 class="text-lg font-bold uppercase">{{ $editingId ? 'Edit category' : 'New category' }}</h2>

            <div>
                <label class="label">Name</label>
                <input class="input" type="text" wire:model="name" placeholder="Game Servers">
                @error('name') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Description</label>
                <textarea class="input" rows="2" wire:model="description"></textarea>
            </div>

            <div class="grid grid-cols-2 items-end gap-4">
                <div>
                    <label class="label">Sort order</label>
                    <input class="input" type="number" min="0" wire:model="sort_order">
                </div>
                <label class="flex items-center gap-2 pb-2 font-mono text-xs uppercase">
                    <input type="checkbox" wire:model="is_active" class="size-4 accent-ink"> Active
                </label>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-acid flex-1">{{ $editingId ? 'Update' : 'Create' }}</button>
                @if ($editingId)
                    <button type="button" wire:click="cancelEdit" class="btn">Cancel</button>
                @endif
            </div>
        </form>

        <div class="lg:col-span-2">
            <table class="table-brutal">
                <thead>
                    <tr><th>Name</th><th>Packages</th><th>Sort</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="font-bold">{{ $category->name }}</td>
                            <td class="font-mono">{{ $category->packages_count }}</td>
                            <td class="font-mono">{{ $category->sort_order }}</td>
                            <td><x-status-badge :status="$category->is_active ? 'active' : 'cancelled'" /></td>
                            <td class="space-x-1 whitespace-nowrap">
                                <button wire:click="edit({{ $category->id }})" class="btn btn-sm">Edit</button>
                                <button wire:click="delete({{ $category->id }})" wire:confirm="Delete this category?" class="btn btn-sm btn-signal">Del</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center font-mono text-ash">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
