{{-- F5: a table of ticket orders. Needs $orders, $names; $showEvent to add the event column; $tableId. --}}
@php use App\Helpers\EventTickets; use App\Http\Controllers\EventSalesController; $canSeeSale = in_array('event.sales', json_decode(session('user_permissions') ?? '[]', true) ?: []); @endphp
<div class="table-responsive m-t-10">
    <table id="{{ $tableId ?? 'eventOrdersTable' }}" class="display nowrap table table-hover table-striped table-bordered table event-orders-table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.event_no_sales') }}">
        <thead><tr>
            @if ($canSeeSale)<th class="no-sort" data-priority="1">{{ trans('lang.actions') }}</th>@endif
            <th>{{ trans('lang.date') }}</th><th>{{ trans('lang.event_order_id') }}</th><th>{{ trans('lang.customer') }}</th>
            @if (!empty($showEvent))<th>{{ trans('lang.event_singular') }}</th>@endif
            <th>{{ trans('lang.event_tickets') }}</th><th>{{ trans('lang.event_paid') }}</th><th>{{ trans('lang.event_commission') }}</th>
            <th>{{ trans('lang.event_organizer_share') }}</th><th>{{ trans('lang.payment_method') }}</th><th>{{ trans('lang.status') }}</th>
        </tr></thead>
        <tbody>
        @foreach ($orders as $o)
            @php $cur = $o['currency'] ?? ''; $st = (string)($o['status'] ?? ''); @endphp
            <tr>
                @if ($canSeeSale)<td><span class="action-btn"><a href="{{ route('event-sales.show', $o['id']) }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>@endif
                <td data-order="{{ ($o['createdAt'] ?? null) instanceof \DateTimeInterface ? $o['createdAt']->getTimestamp() : 0 }}">{{ EventTickets::display($o['createdAt'] ?? null) }}</td>
                <td>@if ($canSeeSale)<a href="{{ route('event-sales.show', $o['id']) }}">{{ $o['id'] }}</a>@else{{ $o['id'] }}@endif</td>
                <td>{{ $names[$o['userId'] ?? ''] ?? ($o['userId'] ?? '') }}</td>
                @if (!empty($showEvent))<td>@if (!empty($o['eventId']))<a href="{{ route('events.show', $o['eventId']) }}">{{ $o['eventTitle'] ?? $o['eventId'] }}</a>@endif</td>@endif
                <td>{{ EventSalesController::itemsText($o) }}</td>
                <td data-order="{{ is_numeric($o['total'] ?? null) ? $o['total'] : 0 }}">{{ EventTickets::amount($o['total'] ?? 0, $cur) }}</td>
                <td>{{ EventTickets::amount($o['commission'] ?? 0, $cur) }}</td>
                <td>{{ EventTickets::amount($o['organizerAmount'] ?? 0, $cur) }}</td>
                <td>{{ $o['paymentMethod'] ?? '' }}</td>
                <td><span class="badge {{ $st === 'paid' ? 'badge-success' : ($st === 'refunded' ? 'badge-info' : 'badge-secondary') }}">{{ in_array($st, ['paid', 'refunded', 'canceled'], true) ? trans('lang.event_order_' . $st) : $st }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
