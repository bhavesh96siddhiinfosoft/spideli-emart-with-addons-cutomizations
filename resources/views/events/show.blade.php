@extends('layouts.app')
{{-- F5: Event Management > Events > one event (laid out like the Store details page): the summary cards, the event's
     details, its ticket types, its page content and its sales. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $cur = $event['currency'] ?? '';
    $tz = $event['timezone'] ?? null;
    $t = $totals[$cur] ?? ['orders' => 0, 'tickets' => 0, 'total' => 0, 'commission' => 0, 'organizer' => 0];
    $commissionText = $commission['source'] === 'none' ? trans('lang.event_commission_none')
        : ($commission['type'] === 'fixed' ? EventTickets::amount($commission['value'], $cur) : rtrim(rtrim(number_format($commission['value'], 2, '.', ''), '0'), '.') . ' %')
          . ' ' . trans('lang.event_per_ticket') . ' (' . ($commission['source'] === 'event' ? trans('lang.event_commission_own') : trans('lang.event_commission_section')) . ')';
@endphp
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <div class="d-flex top-title-section justify-content-between">
                <div class="d-flex top-title-left align-self-center">
                    <span class="icon mr-3"><img src="{{ asset('images/calendar.png') }}" alt=""></span>
                    <h3 class="mb-0">{{ trans('lang.event_details') }} <span class="itemTitle">{{ $event['title'] ?? '' }}</span></h3>
                </div>
            </div>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('events') }}">{{ trans('lang.event_plural') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.event_details') }}</li>
            </ol>
        </div>
    </div>
    @include('events._top', ['pageTitle' => '', 'messagesOnly' => true])
    <div class="container-fluid">
        <div class="admin-top-section">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex top-title-section justify-content-between">
                        <div class="d-flex top-title-left align-self-center">
                            @include('events._pill', ['state' => $availability])
                            @if (empty($event['isPublished']))<span class="badge badge-secondary ml-2">{{ trans('lang.event_draft') }}</span>@endif
                            @if (!empty($event['isFeatured']))<span class="badge badge-primary ml-2">{{ trans('lang.event_featured') }}</span>@endif
                        </div>
                        <div class="d-flex top-title-right align-self-center">
                            @if (in_array('events.edit', $eventPerms))
                                <div class="card-header-right">
                                    <a href="{{ route('events.edit', $event['id']) }}" class="btn-primary btn rounded-full"><i class="mdi mdi-lead-pencil mr-2"></i>{{ trans('lang.event_edit') }}</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="resttab-sec mb-4">
            <div class="row">
                @foreach ([[(int)($event['ticketsSold'] ?? 0) . ' / ' . (int)($event['totalQuantity'] ?? 0), trans('lang.event_tickets_sold'), 'events/ev_sold.png', 'bg--1'],
                           [EventTickets::amount($t['total'], $cur), trans('lang.event_paid'), 'total_earnings.png', 'bg--5'],
                           [EventTickets::amount($t['commission'], $cur), trans('lang.event_commission'), 'admin_commission.png', 'bg--6'],
                           [EventTickets::amount($t['organizer'], $cur), trans('lang.event_organizer_share'), 'events/org_share.png', 'bg--9']] as [$value, $label, $img, $bg])
                    <div class="col-md-3">
                        <div class="card card-box-with-icon {{ $bg }}">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div class="card-box-with-content">
                                    <h4 class="text-dark-2 mb-1 h4">{{ $value }}</h4>
                                    <p class="mb-0 small text-dark-2">{{ $label }}</p>
                                </div>
                                <span class="box-icon ab"><img src="{{ asset('images/' . $img) }}" alt=""></span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="restaurant_info-section">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_details') }}</h3>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="restaurant_info_left">
                                <div class="d-flex mb-1">
                                    <div class="sis-img" id="event_image">
                                        @if (!empty($event['image']))<img src="{{ $event['image'] }}" alt="" style="width:220px;max-width:100%;border-radius:8px">@endif
                                    </div>
                                    <div class="sis-content pl-4">
                                        <div class="sis-content-title d-flex align-items-center mb-1">
                                            <h5 class="text-dark-2 mb-0 font-18 font-semibold">{{ $event['title'] ?? '' }}</h5>
                                        </div>
                                        <ul class="p-0 info-list mb-0" id="eventDetails">
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_date') }}</label>
                                                <span>{{ EventTickets::display($event['startAt'] ?? null, $tz) }}@if (!empty($event['endAt'])) – {{ EventTickets::display($event['endAt'], $tz) }}@endif <span class="text-muted small">({{ $tz }})</span></span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_venue') }}</label>
                                                <span>{{ $event['venueName'] ?? '' }}@if (!empty($event['venueAddress'])), {{ $event['venueAddress'] }}@endif</span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_from_price') }}</label>
                                                <span>{{ isset($event['fromPrice']) && $event['fromPrice'] !== null ? EventTickets::amount($event['fromPrice'], $cur) : '-' }}</span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_category') }}</label>
                                                <span>{{ $event['categoryName'] ?? '' }}</span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_organizer') }}</label>
                                                <span>{{ $event['organizerName'] ?? '' }}</span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.section') }} / {{ trans('lang.event_region') }}</label>
                                                <span>{{ $sectionName }} / {{ $regionName }} ({{ $cur }})</span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_commission') }}</label>
                                                <span>{{ $commissionText }}</span></li>
                                            <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_max_per_order') }}</label>
                                                <span>{{ (int)($event['maxPerOrder'] ?? 10) }}</span></li>
                                            @if (!empty($event['statusNote']))
                                                <li class="d-flex align-items-center mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_status_note') }}</label>
                                                    <span>{{ $event['statusNote'] }}</span></li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_ticket_types') }}</h3></div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table class="display nowrap table table-hover table-striped table-bordered table" id="eventTicketTypes" width="100%">
                                    <thead><tr><th>{{ trans('lang.event_ticket_type') }}</th><th>{{ trans('lang.price') }}</th><th>{{ trans('lang.event_commission') }}</th><th>{{ trans('lang.event_quantity') }}</th><th>{{ trans('lang.event_sold') }}</th><th>{{ trans('lang.event_left') }}</th><th>{{ trans('lang.event_on_sale') }}</th></tr></thead>
                                    <tbody>
                                    @foreach ($types as $tt)
                                        <tr>
                                            <td>{{ $tt['name'] }}</td>
                                            <td>{{ EventTickets::amount($tt['price'], $cur) }}</td>
                                            <td>{{ EventTickets::amount(EventTickets::commissionOn($tt['price'], $commission), $cur) }}</td>
                                            <td>{{ $tt['quantity'] }}</td>
                                            <td>{{ $tt['sold'] }}</td>
                                            <td>{{ max(0, $tt['quantity'] - $tt['sold']) }}@if ($tt['sold'] >= $tt['quantity']) <span class="badge badge-danger">{{ trans('lang.event_state_sold_out') }}</span>@endif</td>
                                            <td>{{ $tt['isActive'] ? trans('lang.yes') : trans('lang.no') }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $parts = array_filter(['description' => 'lang.description', 'program' => 'lang.event_program', 'accessInfo' => 'lang.event_access', 'practicalInfo' => 'lang.event_practical', 'conditions' => 'lang.event_conditions'],
                    function ($label, $k) use ($event) { return trim((string)($event[$k] ?? '')) !== ''; }, ARRAY_FILTER_USE_BOTH);
            @endphp
            @if ($parts || !empty($event['documents']))
                <div class="row">
                    <div class="col-12">
                        <div class="card border">
                            <div class="card-header d-flex justify-content-between align-items-center border-0">
                                <div class="card-header-title"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_page_content') }}</h3></div>
                            </div>
                            <div class="card-body">
                                <ul class="p-0 info-list mb-0">
                                    @foreach ($parts as $k => $label)
                                        <li class="d-flex mb-3"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans($label) }}</label>
                                            <span style="white-space:pre-line">{{ $event[$k] }}</span></li>
                                    @endforeach
                                    @if (!empty($event['documents']))
                                        <li class="d-flex mb-3"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_documents') }}</label>
                                            <span>@foreach ($event['documents'] as $d)<a href="{{ $d['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="d-block"><i class="mdi mdi-file-pdf mr-1"></i>{{ $d['name'] ?? '' }}</a>@endforeach</span></li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_sales') }} <span class="counter ml-2">{{ count($orders) }}</span></h3></div>
                        </div>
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
                            @include('events._orders', ['orders' => $orders, 'names' => $names, 'showEvent' => false, 'tableId' => 'eventOrdersTable'])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@endsection
