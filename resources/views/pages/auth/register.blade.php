<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::guest')] class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register()
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(route('dashboard'), navigate: false);
    }
};
?>

<div class="w-full max-w-md">
    <div class="mb-6 text-center">
        <span class="inline-block border-2 border-ink bg-acid px-3 py-2 text-2xl font-bold shadow-brutal">FABLE BILLING</span>
    </div>

    <form wire:submit="register" class="card space-y-4 p-8">
        <h1 class="text-2xl font-bold uppercase">Create account_</h1>

        <div>
            <label class="label" for="name">Name</label>
            <input class="input" type="text" id="name" wire:model="name" placeholder="Jane Doe" required autofocus>
            @error('name') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" wire:model="email" placeholder="you@example.com" required>
            @error('email') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label" for="password">Password</label>
            <input class="input" type="password" id="password" wire:model="password" placeholder="min. 8 characters" required>
            @error('password') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label" for="password_confirmation">Confirm password</label>
            <input class="input" type="password" id="password_confirmation" wire:model="password_confirmation" required>
        </div>

        <button type="submit" class="btn btn-acid w-full" wire:loading.attr="disabled">
            <span wire:loading.remove>Register →</span>
            <span wire:loading>Creating…</span>
        </button>

        <p class="text-center font-mono text-xs uppercase">
            Have an account? <a href="{{ route('login') }}" wire:navigate class="font-bold underline decoration-2 underline-offset-2 hover:bg-acid">Sign in</a>
        </p>
    </form>
</div>
