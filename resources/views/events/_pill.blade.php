{{-- F5: the event's status as the customer sees it. Needs $state. --}}
@php
    $pillClass = ['available' => 'badge-success', 'almost_sold_out' => 'badge-warning', 'sold_out' => 'badge-danger',
        'canceled' => 'badge-dark', 'postponed' => 'badge-info', 'ended' => 'badge-secondary'][$state] ?? 'badge-secondary';
@endphp
<span class="badge {{ $pillClass }}">{{ trans('lang.event_state_' . $state) }}</span>
