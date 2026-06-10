@props(['status'])

@php
    $classes = match ($status) {
        'active', 'paid', 'approved' => 'bg-acid',
        'pending', 'unpaid', 'provisioning' => 'bg-lilac',
        'suspended', 'failed', 'rejected' => 'bg-signal text-paper',
        'terminated', 'cancelled' => 'bg-ink text-paper',
        default => 'bg-paper',
    };
@endphp

<span {{ $attributes->merge(['class' => "badge $classes"]) }}>{{ $status }}</span>
