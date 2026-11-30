@extends('layouts.app')
{{-- F5: Event Management > Events > one event: its page, ticket types and sales. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $cur = $event['currency'] ?? '';
    $tz = $event['timezone'] ?? null;
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => $event['title'] ?? trans('lang.event_singular'), 'tab' => 'events'])
    <div class="container-fluid">
        <div class="card border mb-4">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <h3 class="text-dark-2 mb-0 h4">{{ $event['title'] ?? '' }} @include('events._pill', ['state' => $availability])
                    @if (empty($event['isPublished']))<span class="badge badge-secondary">{{ trans('lang.event_draft') }}</span>@endif
                    @if (!empty($event['isFeatured']))<span class="badge badge-primary">{{ trans('lang.event_featured') }}</span>@endif</h3>
                @if (in_array('events.edit', $eventPerms))
                    <a class="btn btn-primary" href="{{ route('events.edit', $event['id']) }}"><i class="mdi mdi-lead-pencil mr-1"></i>{{ trans('lang.edit') }}</a>
                @endif
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">@if (!empty($event['image']))<img src="{{ $event['image'] }}" alt="" class="img-fluid rounded">@endif</div>
                    <div class="col-md-8">
                        <table class="table table-sm table-borderless mb-0" id="eventDetails">
                            <tr><th style="width:200px">{{ trans('lang.event_date') }}</th><td>{{ EventTickets::display($event['startAt'] ?? null, $tz) }}@if (!empty($event['endAt'])) – {{ EventTickets::display($event['endAt'], $tz) }}@endif <span class="text-muted small">({{ $tz }})</span></td></tr>
                            <tr><th>{{ trans('lang.event_venue') }}</th><td>{{ $event['venueName'] ?? '' }}@if (!empty($event['venueAddress']))<div class="small text-muted">{{ $event['venueAddress'] }}</div>@endif</td></tr>
                            <tr><th>{{ trans('lang.event_from_price') }}</th><td>{{ isset($event['fromPrice']) && $event['fromPrice'] !== null ? EventTickets::amount($event['fromPrice'], $cur) : '-' }}</td></tr>
                            <tr><th>{{ trans('lang.event_category') }}</th><td>{{ $event['categoryName'] ?? '' }}</td></tr>
                            <tr><th>{{ trans('lang.event_organizer') }}</th><td>{{ $event['organizerName'] ?? '' }}</td></tr>
                            <tr><th>{{ trans('lang.section') }} / {{ trans('lang.event_region') }}</th><td>{{ $sectionName }} / {{ $regionName }} ({{ $cur }})</td></tr>
                            <tr><th>{{ trans('lang.event_commission') }}</th><td>
                                @if ($commission['source'] === 'none'){{ trans('lang.event_commission_none') }}
                                @else{{ $commission['type'] === 'fixed' ? EventTickets::amount($commission['value'], $cur) : rtrim(rtrim(number_format($commission['value'], 2, '.', ''), '0'), '.') . ' %' }} {{ trans('lang.event_per_ticket') }}
                                    <span class="text-muted small">({{ $commission['source'] === 'event' ? trans('lang.event_commission_own') : trans('lang.event_commission_section') }})</span>@endif
                            </td></tr>
                            <tr><th>{{ trans('lang.event_max_per_order') }}</th><td>{{ (int)($event['maxPerOrder'] ?? 10) }}</td></tr>
                            @if (!empty($event['statusNote']))<tr><th>{{ trans('lang.event_status_note') }}</th><td>{{ $event['statusNote'] }}</td></tr>@endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border mb-4">
            <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_ticket_types') }}</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="eventTicketTypes">
                        <thead><tr><th>{{ trans('lang.event_ticket_type') }}</th><th>{{ trans('lang.price') }}</th><th>{{ trans('lang.event_commission') }}</th><th>{{ trans('lang.event_quantity') }}</th><th>{{ trans('lang.event_sold') }}</th><th>{{ trans('lang.event_left') }}</th><th>{{ trans('lang.event_on_sale') }}</th></tr></thead>
                        <tbody>
                        @foreach ($types as $t)
                            <tr>
                                <td>{{ $t['name'] }}</td>
                                <td>{{ EventTickets::amount($t['price'], $cur) }}</td>
                                <td>{{ EventTickets::amount(EventTickets::commissionOn($t['price'], $commission), $cur) }}</td>
                                <td>{{ $t['quantity'] }}</td>
                                <td>{{ $t['sold'] }}</td>
                                <td>{{ max(0, $t['quantity'] - $t['sold']) }}@if ($t['sold'] >= $t['quantity']) <span class="badge badge-danger">{{ trans('lang.event_state_sold_out') }}</span>@endif</td>
                                <td>{{ $t['isActive'] ? trans('lang.yes') : trans('lang.no') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @foreach (['description' => 'lang.description', 'program' => 'lang.event_program', 'accessInfo' => 'lang.event_access', 'practicalInfo' => 'lang.event_practical', 'conditions' => 'lang.event_conditions'] as $k => $label)
            @if (trim((string)($event[$k] ?? '')) !== '')
                <div class="card border mb-3"><div class="card-body">
                    <h5>{{ trans($label) }}</h5>
                    <div style="white-space:pre-line">{{ $event[$k] }}</div>
                </div></div>
            @endif
        @endforeach

        @if (!empty($event['documents']))
            <div class="card border mb-4"><div class="card-body">
                <h5>{{ trans('lang.event_documents') }}</h5>
                <ul class="mb-0">@foreach ($event['documents'] as $d)<li><a href="{{ $d['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $d['name'] ?? '' }}</a></li>@endforeach</ul>
            </div></div>
        @endif

        <div class="card border mb-4">
            <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_sales') }} <span class="counter ml-2">{{ count($orders) }}</span></h3></div>
            <div class="card-body">
                @if (($event['status'] ?? '') === 'canceled' && $paidLeft > 0)
                    <div class="alert alert-warning d-flex justify-content-between align-items-center" id="eventRefundLeft">
                        <span>{{ trans('lang.event_refund_left', ['n' => $paidLeft]) }}</span>
                        @if (in_array('events.edit', $eventPerms))
                            <form method="POST" action="{{ route('events.refund', $event['id']) }}" onsubmit="return confirm({{ json_encode(trans('lang.event_cancel_confirm')) }})">
                                @csrf
                                <button type="submit" class="btn btn-warning">{{ trans('lang.event_refund_now') }}</button>
                            </form>
                        @endif
                    </div>
                @endif
                @include('events._totals', ['totals' => $totals])
                @include('events._orders', ['orders' => $orders, 'names' => $names, 'showEvent' => false])
            </div>
        </div>
    </div>
</div>
@endsection
