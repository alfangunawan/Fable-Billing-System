<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function updateProfile()
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore(auth()->id())],
        ]);

        auth()->user()->update(['name' => $this->name, 'email' => $this->email]);
        session()->flash('profile_saved', true);
    }

    public function updatePassword()
    {
        $this->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        auth()->user()->update(['password' => Hash::make($this->password)]);
        $this->reset('current_password', 'password', 'password_confirmation');
        session()->flash('password_saved', true);
    }
};
?>

<div class="mx-auto max-w-2xl space-y-8">
    <h1 class="text-4xl font-bold uppercase">Profile_</h1>

    <form wire:submit="updateProfile" class="card space-y-4 p-8">
        <h2 class="text-xl font-bold uppercase">Account</h2>

        @if (session('profile_saved'))
            <div class="border-2 border-ink bg-acid p-3 font-mono text-xs font-bold uppercase">✓ Saved.</div>
        @endif

        <div>
            <label class="label" for="name">Name</label>
            <input class="input" type="text" id="name" wire:model="name">
            @error('name') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" wire:model="email">
            @error('email') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn btn-acid">Save changes</button>
    </form>

    <form wire:submit="updatePassword" class="card space-y-4 p-8">
        <h2 class="text-xl font-bold uppercase">Password</h2>

        @if (session('password_saved'))
            <div class="border-2 border-ink bg-acid p-3 font-mono text-xs font-bold uppercase">✓ Password updated.</div>
        @endif

        <div>
            <label class="label" for="current_password">Current password</label>
            <input class="input" type="password" id="current_password" wire:model="current_password">
            @error('current_password') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="password">New password</label>
                <input class="input" type="password" id="password" wire:model="password">
                @error('password') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirm</label>
                <input class="input" type="password" id="password_confirmation" wire:model="password_confirmation">
            </div>
        </div>

        <button type="submit" class="btn btn-ink">Update password</button>
    </form>
</div>
