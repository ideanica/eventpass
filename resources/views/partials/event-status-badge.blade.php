@php
/**
 * Partial: partials.event-status-badge
 * Variables:
 *   $status  — string: draft|upcoming|ongoing|completed|archived
 *   $dense   — bool: omit text label (icon-only), default false
 */
$statusClass = match($status ?? '') {
    'upcoming'  => 'badge-blue',
    'ongoing'   => 'badge-green',
    'completed' => 'badge-gray',
    'archived'  => 'badge-gray',
    default     => 'badge-orange', // draft
};
$statusLabel = __('app.status.' . ($status ?? 'draft'));
@endphp
<span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
