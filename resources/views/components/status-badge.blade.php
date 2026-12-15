@props(['status'])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $map = [
        'active' => 'bg-success-subtle text-success',
        'published' => 'bg-success-subtle text-success',
        'paid' => 'bg-success-subtle text-success',
        'approved' => 'bg-success-subtle text-success',
        'attending' => 'bg-success-subtle text-success',
        'draft' => 'bg-secondary-subtle text-secondary',
        'pending' => 'bg-warning-subtle text-warning-emphasis',
        'awaiting_payment' => 'bg-warning-subtle text-warning-emphasis',
        'submitted' => 'bg-info-subtle text-info-emphasis',
        'inactive' => 'bg-secondary-subtle text-secondary',
        'archived' => 'bg-secondary-subtle text-secondary',
        'expired' => 'bg-danger-subtle text-danger',
        'suspended' => 'bg-danger-subtle text-danger',
        'rejected' => 'bg-danger-subtle text-danger',
        'failed' => 'bg-danger-subtle text-danger',
        'cancelled' => 'bg-danger-subtle text-danger',
        'not_attending' => 'bg-danger-subtle text-danger',
        'refunded' => 'bg-dark-subtle text-dark',
    ];
    $badgeClass = $map[$value] ?? 'bg-secondary-subtle text-secondary';
@endphp

<span {{ $attributes->merge(['class' => "badge rounded-pill {$badgeClass} px-2 py-1 text-capitalize"]) }}>
    {{ str_replace('_', ' ', $value) }}
</span>
