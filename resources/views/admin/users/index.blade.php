<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            'users' => User::query()
                ->withCount('orders')
                ->when($this->search, fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")))
                ->latest()
                ->paginate(20),
        ]);
    }
};
?>

<div class="space-y-6">
    <h1 class="text-3xl font-bold uppercase">Users_</h1>

    <div class="card p-4">
        <label class="label">Search</label>
        <input class="input" type="text" wire:model.live.debounce.400ms="search" placeholder="name or email…">
    </div>

    <table class="table-brutal">
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Balance</th><th>Services</th><th>Joined</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td class="font-bold">{{ $user->name }}</td>
                    <td class="font-mono text-xs">{{ $user->email }}</td>
                    <td><x-status-badge :status="$user->role" class="{{ $user->isAdmin() ? 'bg-signal text-paper' : 'bg-paper' }}" /></td>
                    <td class="font-mono">{{ \App\Support\Money::format($user->balance) }}</td>
                    <td class="font-mono">{{ $user->orders_count }}</td>
                    <td class="font-mono text-xs">{{ $user->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.users.show', $user) }}" wire:navigate class="btn btn-sm">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center font-mono text-ash">No users found.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $users->links() }}
</div>
