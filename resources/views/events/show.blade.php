@extends('layouts.app')
{{-- F5: Event Management > Events > one event, laid out like the Store details page: summary cards, the details with
     the map, the organizer and the documents, the ticket types, the event page's texts and the sales. --}}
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
    $lat = is_numeric($event['latitude'] ?? null) ? (float)$event['latitude'] : null;
    $lng = is_numeric($event['longitude'] ?? null) ? (float)$event['longitude'] : null;
    $hasMap = $lat !== null && $lng !== null && !($lat == 0 && $lng == 0);
    $mapQuery = $hasMap ? $lat . ',' . $lng : trim(($event['venueName'] ?? '') . ' ' . ($event['venueAddress'] ?? ''));
    $when = EventTickets::display($event['startAt'] ?? null, $tz);
    if (($event['endAt'] ?? null) instanceof DateTimeInterface && ($event['startAt'] ?? null) instanceof DateTimeInterface) {
        // one evening (even past midnight): only the end time; several days: the end date too
        $short = $event['endAt']->getTimestamp() - $event['startAt']->getTimestamp() < 86400;
        $when .= ' – ' . ($short ? DateTimeImmutable::createFromInterface($event['endAt'])->setTimezone(new DateTimeZone($tz ?: config('app.timezone')))->format('H:i') : EventTickets::display($event['endAt'], $tz));
    }
@endphp
<style>
    /* the theme puts the ":" at the right edge of a 140px label; event labels are longer, so they get a wider column */
    .event-info-list li { align-items: flex-start !important; }
    .event-info-list label { min-width: 140px; width: 140px; flex-shrink: 0; padding-right: 24px; }
    .event-info-list span { flex: 1; }
    .event-doc-list li { padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
    .event-doc-list li:last-child { border-bottom: 0; }
</style>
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
                        <div class="d-flex top-title-left align-self-center"></div>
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

        {{-- the details and the map, as the store's --}}
        <div class="restaurant_info-section">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_details') }}</h3>
                    </div>
                    <div>@include('events._pill', ['state' => $availability])
                        @if (empty($event['isPublished']))<span class="badge badge-secondary ml-1">{{ trans('lang.event_draft') }}</span>@endif
                        @if (!empty($event['isFeatured']))<span class="badge badge-primary ml-1">{{ trans('lang.event_featured') }}</span>@endif</div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="restaurant_info_left">
                                <div class="d-flex mb-1">
                                    <div class="sis-img" id="event_image">
                                        @if (!empty($event['image']))<img src="{{ $event['image'] }}" alt="">@endif
                                    </div>
                                    <div class="sis-content pl-4 flex-grow-1">
                                        <div class="sis-content-title d-flex align-items-center mb-2">
                                            <h5 class="text-dark-2 mb-0 font-18 font-semibold">{{ $event['title'] ?? '' }}</h5>
                                        </div>
                                        <ul class="p-0 info-list event-info-list mb-0" id="eventDetails">
                                            <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_date') }}</label>
                                                <span>{{ $when }} <span class="text-muted small">({{ $tz }})</span></span></li>
                                            <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_venue') }}</label>
                                                <span>{{ $event['venueName'] ?? '' }}@if (!empty($event['venueAddress']))<br><span class="text-muted">{{ $event['venueAddress'] }}</span>@endif</span></li>
                                            <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_from_price') }}</label>
                                                <span>{{ isset($event['fromPrice']) && $event['fromPrice'] !== null ? EventTickets::amount($event['fromPrice'], $cur) : '-' }}</span></li>
                                            <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_category') }}</label>
                                                <span>{{ $event['categoryName'] ?? '' }}</span></li>
                                            <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_region') }}</label>
                                                <span>{{ $regionName }} ({{ $cur }})</span></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_commission') }}</label>
                                        <p>{{ $commissionText }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_max_per_order') }}</label>
                                        <p>{{ (int)($event['maxPerOrder'] ?? 10) }}</p>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.section') }}</label>
                                        <p>{{ $sectionName }}</p>
                                    </div>
                                    @if (!empty($event['statusNote']))
                                        <div class="col-md-12">
                                            <label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_status_note') }}</label>
                                            <p>{{ $event['statusNote'] }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="map-box" id="event_map_box">
                                @if ($mapQuery !== '')
                                    <iframe class="gmap_iframe" width="100%" height="260" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" style="border:0;border-radius:8px"
                                        src="https://maps.google.com/maps?width=600&amp;height=260&amp;hl=en&amp;q={{ urlencode($mapQuery) }}&amp;t=&amp;z=15&amp;ie=UTF8&amp;iwloc=B&amp;output=embed"></iframe>
                                    @if ($hasMap)<a class="small" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ $lat }},{{ $lng }}"><i class="mdi mdi-map-marker mr-1"></i>{{ trans('lang.event_open_in_maps') }}</a>@endif
                                @else
                                    <p class="text-muted">{{ trans('lang.event_no_location') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- the organizer and the documents, as the store's owner details and gallery --}}
        <div class="restaurant_info-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="card border h-100">
                        <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                            <div class="card-header-title"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_organizer') }}</h3></div>
                        </div>
                        <div class="card-body" id="event_organizer">
                            <div class="d-flex align-items-center mb-3">
                                <div class="sis-img profile_image">@if (!empty($organizer['logo']))<img src="{{ $organizer['logo'] }}" alt="">@endif</div>
                                <div class="pl-3"><h5 class="text-dark-2 mb-0 font-18 font-semibold">{{ $organizer['name'] ?? ($event['organizerName'] ?? '') }}</h5></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="mb-1 font-wi font-semibold text-dark-2">{{ trans('lang.phone') }}</label>
                                    <p>{{ $organizer['phone'] ?? '-' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <label class="mb-1 font-wi font-semibold text-dark-2">{{ trans('lang.email') }}</label>
                                    <p>{{ $organizer['email'] ?? '-' }}</p>
                                </div>
                                @if (!empty($organizer['website']))
                                    <div class="col-md-12">
                                        <label class="mb-1 font-wi font-semibold text-dark-2">{{ trans('lang.event_website') }}</label>
                                        <p><a href="{{ $organizer['website'] }}" target="_blank" rel="noopener noreferrer">{{ $organizer['website'] }}</a></p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border h-100">
                        <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                            <div class="card-header-title"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_documents') }}</h3></div>
                        </div>
                        <div class="card-body">
                            @if (!empty($event['documents']))
                                <ul class="list-unstyled mb-0 event-doc-list">
                                    @foreach ($event['documents'] as $d)
                                        <li class="d-flex align-items-center">
                                            <i class="mdi mdi-file-pdf text-danger mr-3" style="font-size:28px"></i>
                                            <span class="flex-grow-1 font-semibold">{{ $d['name'] ?? '' }}</span>
                                            <a href="{{ $d['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-open-in-new mr-1"></i>{{ trans('lang.event_open_pdf') }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted mb-0">{{ trans('lang.event_no_documents') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-list mt-4">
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
                                            <td>@if ($tt['isActive'])<span class="badge badge-success">{{ trans('lang.yes') }}</span>@else<span class="badge badge-secondary">{{ trans('lang.no') }}</span>@endif</td>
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
            @if ($parts)
                <div class="row">
                    @foreach ($parts as $k => $label)
                        <div class="col-md-6 mb-4">
                            <div class="card border h-100">
                                <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                                    <div class="card-header-title"><h3 class="text-dark-2 mb-0 h4">{{ trans($label) }}</h3></div>
                                </div>
                                <div class="card-body"><p class="mb-0" style="white-space:pre-line">{{ $event[$k] }}</p></div>
                            </div>
                        </div>
                    @endforeach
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
