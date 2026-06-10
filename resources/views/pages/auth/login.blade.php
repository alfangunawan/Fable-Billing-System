<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::guest')] class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', 'Invalid credentials.');

            return;
        }

        session()->regenerate();

        return $this->redirect(route('dashboard'), navigate: false);
    }
};
?>

<div class="w-full max-w-md">
    <div class="mb-6 text-center">
        <span class="inline-block border-2 border-ink bg-acid px-3 py-2 text-2xl font-bold shadow-brutal">FABLE BILLING</span>
    </div>

    <form wire:submit="login" class="card space-y-4 p-8">
        <h1 class="text-2xl font-bold uppercase">Sign in_</h1>

        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" wire:model="email" placeholder="you@example.com" required autofocus>
            @error('email') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label" for="password">Password</label>
            <input class="input" type="password" id="password" wire:model="password" placeholder="••••••••" required>
            @error('password') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 font-mono text-xs uppercase">
            <input type="checkbox" wire:model="remember" class="size-4 accent-ink">
            Remember me
        </label>

        <button type="submit" class="btn btn-acid w-full" wire:loading.attr="disabled">
            <span wire:loading.remove>Enter →</span>
            <span wire:loading>Checking…</span>
        </button>

        <p class="text-center font-mono text-xs uppercase">
            No account? <a href="{{ route('register') }}" wire:navigate class="font-bold underline decoration-2 underline-offset-2 hover:bg-acid">Register</a>
        </p>
    </form>
</div>
