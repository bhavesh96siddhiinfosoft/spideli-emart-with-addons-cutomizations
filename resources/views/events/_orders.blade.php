{{-- F5: a table of ticket orders. Needs $orders, $names; $showEvent to add the event column. --}}
@php use App\Helpers\EventTickets; use App\Http\Controllers\EventSalesController; @endphp
<div class="table-responsive">
    <table class="table table-bordered table-striped event-orders-table">
        <thead><tr>
            <th>{{ trans('lang.date') }}</th><th>{{ trans('lang.event_order_id') }}</th><th>{{ trans('lang.customer') }}</th>
            @if (!empty($showEvent))<th>{{ trans('lang.event_singular') }}</th>@endif
            <th>{{ trans('lang.event_tickets') }}</th><th>{{ trans('lang.event_paid') }}</th><th>{{ trans('lang.event_commission') }}</th>
            <th>{{ trans('lang.event_organizer_share') }}</th><th>{{ trans('lang.payment_method') }}</th><th>{{ trans('lang.status') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($orders as $o)
            @php $cur = $o['currency'] ?? ''; $st = (string)($o['status'] ?? ''); @endphp
            <tr>
                <td>{{ EventTickets::display($o['createdAt'] ?? null) }}</td>
                <td>{{ $o['id'] }}</td>
                <td>{{ $names[$o['userId'] ?? ''] ?? ($o['userId'] ?? '') }}</td>
                @if (!empty($showEvent))<td>@if (!empty($o['eventId']))<a href="{{ route('events.show', $o['eventId']) }}">{{ $o['eventTitle'] ?? $o['eventId'] }}</a>@endif</td>@endif
                <td>{{ EventSalesController::itemsText($o) }}</td>
                <td>{{ EventTickets::amount($o['total'] ?? 0, $cur) }}</td>
                <td>{{ EventTickets::amount($o['commission'] ?? 0, $cur) }}</td>
                <td>{{ EventTickets::amount($o['organizerAmount'] ?? 0, $cur) }}</td>
                <td>{{ $o['paymentMethod'] ?? '' }}</td>
                <td><span class="badge {{ $st === 'paid' ? 'badge-success' : ($st === 'refunded' ? 'badge-info' : 'badge-secondary') }}">{{ in_array($st, ['paid', 'refunded', 'canceled'], true) ? trans('lang.event_order_' . $st) : $st }}</span></td>
            </tr>
        @empty
            <tr><td colspan="{{ !empty($showEvent) ? 10 : 9 }}" class="text-muted">{{ trans('lang.event_no_sales') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
