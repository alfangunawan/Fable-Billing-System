<?php

use App\Models\Setting;
use App\Services\Provisioning\ProvisioningException;
use App\Services\Provisioning\Pterodactyl\PterodactylDriver;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::admin')] class extends Component
{
    public string $currency = 'IDR';

    public int $renewalLeadDays = 7;

    public int $graceDays = 2;

    public int $terminateAfterDays = 7;

    public string $pterodactylUrl = '';

    public string $pterodactylApiKey = '';

    public string $connectionStatus = '';

    public function mount()
    {
        $this->currency = (string) Setting::get('billing.currency', 'IDR');
        $this->renewalLeadDays = (int) Setting::get('billing.renewal_lead_days', 7);
        $this->graceDays = (int) Setting::get('billing.grace_days', 2);
        $this->terminateAfterDays = (int) Setting::get('billing.terminate_after_days', 7);
        $this->pterodactylUrl = (string) Setting::get('pterodactyl.url', '');
        // API key intentionally not pre-filled; leave blank to keep the stored one.
    }

    public function save()
    {
        $this->validate([
            'currency' => 'required|in:IDR,USD,EUR',
            'renewalLeadDays' => 'required|integer|min:0|max:60',
            'graceDays' => 'required|integer|min:0|max:60',
            'terminateAfterDays' => 'required|integer|min:0|max:365',
            'pterodactylUrl' => 'nullable|url',
        ]);

        Setting::set('billing.currency', $this->currency);
        Setting::set('billing.renewal_lead_days', $this->renewalLeadDays);
        Setting::set('billing.grace_days', $this->graceDays);
        Setting::set('billing.terminate_after_days', $this->terminateAfterDays);
        Setting::set('pterodactyl.url', rtrim($this->pterodactylUrl, '/'));

        if ($this->pterodactylApiKey !== '') {
            Setting::set('pterodactyl.api_key', $this->pterodactylApiKey);
            $this->pterodactylApiKey = '';
        }

        session()->flash('saved', true);
    }

    public function testConnection()
    {
        try {
            app(PterodactylDriver::class)->testConnection();
            $this->connectionStatus = 'ok';
        } catch (ProvisioningException $e) {
            $this->connectionStatus = $e->getMessage();
        }
    }
};
?>

<div class="mx-auto max-w-3xl space-y-8">
    <h1 class="text-3xl font-bold uppercase">Settings_</h1>

    @if (session('saved'))
        <div class="card border-acid-dark bg-acid p-4 font-bold uppercase">✓ Settings saved.</div>
    @endif

    <form wire:submit="save" class="space-y-8">
        <div class="card space-y-4 p-6">
            <h2 class="text-lg font-bold uppercase">Billing</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Currency</label>
                    <select class="input" wire:model="currency">
                        <option value="IDR">IDR — Rupiah</option>
                        <option value="USD">USD — US Dollar</option>
                        <option value="EUR">EUR — Euro</option>
                    </select>
                </div>
                <div>
                    <label class="label">Renewal invoice lead (days before due)</label>
                    <input class="input" type="number" min="0" wire:model="renewalLeadDays">
                </div>
                <div>
                    <label class="label">Grace period before suspend (days)</label>
                    <input class="input" type="number" min="0" wire:model="graceDays">
                </div>
                <div>
                    <label class="label">Terminate after suspended (days)</label>
                    <input class="input" type="number" min="0" wire:model="terminateAfterDays">
                </div>
            </div>

            <p class="border-2 border-ink/20 bg-bone p-3 font-mono text-xs text-ash">
                Lifecycle: invoice issued <b>{{ $renewalLeadDays }}d</b> before due → overdue + <b>{{ $graceDays }}d</b> grace → suspend → suspended <b>{{ $terminateAfterDays }}d</b> → terminate. Runs daily via <code class="font-bold">fable:billing-run</code>.
            </p>
        </div>

        <div class="card space-y-4 p-6">
            <h2 class="text-lg font-bold uppercase">Pterodactyl panel</h2>

            <div>
                <label class="label">Panel URL</label>
                <input class="input" type="url" wire:model="pterodactylUrl" placeholder="https://panel.example.com">
                @error('pterodactylUrl') <p class="mt-1 font-mono text-xs font-bold text-signal">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Application API key {{ Setting::get('pterodactyl.api_key') ? '(stored — leave blank to keep)' : '' }}</label>
                <input class="input" type="password" wire:model="pterodactylApiKey" placeholder="ptla_…" autocomplete="off">
                <p class="mt-1 font-mono text-xs text-ash">Stored encrypted. Needs an <b>Application</b> API key with users/servers/nests/locations permissions.</p>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" wire:click="testConnection" class="btn btn-sm" wire:loading.attr="disabled">Test connection</button>
                @if ($connectionStatus === 'ok')
                    <span class="badge bg-acid">✓ Connected</span>
                @elseif ($connectionStatus !== '')
                    <span class="font-mono text-xs font-bold text-signal">{{ $connectionStatus }}</span>
                @endif
            </div>
        </div>

        <button type="submit" class="btn btn-acid" wire:loading.attr="disabled">Save settings</button>
    </form>
</div>
