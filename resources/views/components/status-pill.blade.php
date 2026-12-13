@props(['status' => '', 'label' => null])
{{-- Status pill with dot, shared across dashboards. --}}
@php
    $map = [
        'approved' => ['bg-success/10 text-success', '#16a34a', 'Approved'],
        'completed' => ['bg-success/10 text-success', '#16a34a', 'Completed'],
        'paid' => ['bg-success/10 text-success', '#16a34a', 'Paid'],
        'published' => ['bg-success/10 text-success', '#16a34a', 'Published'],
        'pending' => ['bg-accent/15 text-heading', '#FF6D0A', 'Pending'],
        'pending_verification' => ['bg-accent/15 text-heading', '#FF6D0A', 'Verify receipt'],
        'new' => ['bg-accent/15 text-heading', '#FF6D0A', 'New'],
        'rejected' => ['bg-red-50 text-red-700', '#dc2626', 'Rejected'],
        'failed' => ['bg-red-50 text-red-700', '#dc2626', 'Failed'],
        'cancelled' => ['bg-surface text-muted', '#94a3b8', 'Cancelled'],
        'refunded' => ['bg-surface text-muted', '#94a3b8', 'Refunded'],
        'draft' => ['bg-surface text-muted', '#94a3b8', 'Draft'],
        'scheduled' => ['bg-primary/10 text-primary', '#5A4BDA', 'Scheduled'],
        'live' => ['bg-red-50 text-red-700', '#dc2626', 'Live now'],
        'read' => ['bg-primary/10 text-primary', '#5A4BDA', 'Read'],
        'replied' => ['bg-secondary/10 text-secondary', '#2E6ACC', 'Replied'],
        'closed' => ['bg-surface text-muted', '#94a3b8', 'Closed'],
    ];
    [$classes, $dot, $defaultLabel] = $map[$status] ?? ['bg-surface text-muted', '#94a3b8', ucfirst(str_replace('_', ' ', $status))];
@endphp
<span class="chip {{ $classes }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $status === 'live' ? 'animate-pulse' : '' }}" style="background: {{ $dot }}" aria-hidden="true"></span>
    {{ $label ?? $defaultLabel }}
</span>
