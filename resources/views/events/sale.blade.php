@extends('layouts.app')
{{-- F5: Event Management > Ticket sales > one sale: the order, the customer, the event and every ticket with its
     check-in, laid out like the other detail pages (Store details). --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    use App\Http\Controllers\EventSalesController;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $cur = (string)($order['currency'] ?? '');
    $tz = $event['timezone'] ?? null;
    $st = (string)($order['status'] ?? '');
    $stClass = $st === 'paid' ? 'badge-success' : ($st === 'refunded' ? 'badge-info' : 'badge-secondary');
    $used = count(array_filter($tickets, function ($t) { return ($t['status'] ?? '') === 'used'; }));
    $customerName = trim((string)($order['customerName'] ?? '')) !== '' ? $order['customerName'] : trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? ''));
    $ticketBadge = ['valid' => 'badge-success', 'used' => 'badge-secondary', 'refunded' => 'badge-info', 'canceled' => 'badge-dark'];
@endphp
<style>
    .event-info-list li { align-items: flex-start !important; }
    .event-info-list label { min-width: 140px; width: 140px; flex-shrink: 0; padding-right: 24px; }
    .event-info-list span { flex: 1; }
</style>
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <div class="d-flex top-title-section justify-content-between">
                <div class="d-flex top-title-left align-self-center">
                    <span class="icon mr-3"><img src="{{ asset('images/events/ev_orders.png') }}" alt=""></span>
                    <h3 class="mb-0">{{ trans('lang.event_sale_details') }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('event-sales') }}">{{ trans('lang.event_sales') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.event_sale_details') }}</li>
            </ol>
        </div>
    </div>
    @include('events._top', ['pageTitle' => '', 'messagesOnly' => true])
    <div class="container-fluid">
        <div class="resttab-sec mb-4">
            <div class="row">
                @foreach ([[(int)($order['quantity'] ?? count($tickets)) . ' (' . $used . ' ' . trans('lang.event_checked_in_word') . ')', trans('lang.event_tickets'), 'events/ev_sold.png', 'bg--1'],
                           [EventTickets::amount($order['total'] ?? 0, $cur), trans('lang.event_paid'), 'total_earnings.png', 'bg--5'],
                           [EventTickets::amount($order['commission'] ?? 0, $cur), trans('lang.event_commission'), 'admin_commission.png', 'bg--6'],
                           [EventTickets::amount($order['organizerAmount'] ?? 0, $cur), trans('lang.event_organizer_share'), 'events/org_share.png', 'bg--9']] as [$value, $label, $img, $bg])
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
            <div class="row">
                <div class="col-md-6">
                    <div class="card border h-100">
                        <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                            <div class="card-header-title"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_order_details') }}</h3></div>
                            <span class="badge {{ $stClass }}">{{ in_array($st, ['paid', 'refunded', 'canceled'], true) ? trans('lang.event_order_' . $st) : $st }}</span>
                        </div>
                        <div class="card-body">
                            <ul class="p-0 info-list event-info-list mb-0" id="saleDetails">
                                <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_order_id') }}</label><span>{{ $order['id'] }}</span></li>
                                <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.date') }}</label><span>{{ EventTickets::display($order['createdAt'] ?? null) }}</span></li>
                                <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_tickets') }}</label><span>{{ EventSalesController::itemsText($order) }}</span></li>
                                <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.payment_method') }}</label><span>{{ $order['paymentMethod'] ?? '' }}@if (!empty($order['paymentReference'])) <span class="text-muted small">({{ $order['paymentReference'] }})</span>@endif</span></li>
                                <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_region') }}</label><span>{{ $regionName }} ({{ $cur }})</span></li>
                                @if (!empty($order['refundedAt']))
                                    <li class="d-flex mb-2"><label class="mb-0 font-wi font-semibold text-dark-2">{{ trans('lang.event_refunded_on') }}</label><span>{{ EventTickets::display($order['refundedAt']) }}</span></li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border h-100">
                        <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                            <div class="card-header-title"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.customer') }}</h3></div>
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="sis-img profile_image">@if (!empty($customer['profilePictureURL']))<img src="{{ $customer['profilePictureURL'] }}" alt="">@endif</div>
                                <div class="pl-3"><h5 class="text-dark-2 mb-0 font-18 font-semibold">{{ $customerName }}</h5></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><label class="mb-1 font-wi font-semibold text-dark-2">{{ trans('lang.email') }}</label><p>{{ $customer['email'] ?? '-' }}</p></div>
                                <div class="col-md-6"><label class="mb-1 font-wi font-semibold text-dark-2">{{ trans('lang.phone') }}</label><p>{{ trim(($customer['countryCode'] ?? '') . ' ' . ($customer['phoneNumber'] ?? '')) ?: '-' }}</p></div>
                            </div>
                            <hr>
                            <label class="mb-1 font-wi font-semibold text-dark-2">{{ trans('lang.event_singular') }}</label>
                            <div class="d-flex align-items-center">
                                @if (!empty($event['image']))<img src="{{ $event['image'] }}" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:6px" class="mr-3">@endif
                                <div>
                                    @if (!empty($event['id']) && in_array('events', $eventPerms))<a href="{{ route('events.show', $event['id']) }}" class="font-semibold">{{ $event['title'] ?? ($order['eventTitle'] ?? '') }}</a>@else<span class="font-semibold">{{ $order['eventTitle'] ?? '' }}</span>@endif
                                    <div class="small text-muted">{{ EventTickets::display($event['startAt'] ?? null, $tz) }}@if (!empty($event['venueName'])) · {{ $event['venueName'] }}@endif</div>
                                </div>
                            </div>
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
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_tickets') }} <span class="counter ml-2">{{ count($tickets) }}</span></h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.event_sale_tickets_help') }}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table class="display nowrap table table-hover table-striped table-bordered table event-datatable" id="saleTickets" width="100%" data-empty="{{ trans('lang.event_no_sales') }}">
                                    <thead><tr><th>{{ trans('lang.event_ticket_no') }}</th><th>{{ trans('lang.event_ticket_type') }}</th><th>{{ trans('lang.price') }}</th><th>{{ trans('lang.event_ticket_code') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.event_checkin_used_at') }}</th><th>{{ trans('lang.event_checkin_by') }}</th></tr></thead>
                                    <tbody>
                                    @foreach ($tickets as $tk)
                                        @php $ts = (string)($tk['status'] ?? ''); @endphp
                                        <tr>
                                            <td>{{ $tk['id'] }}</td>
                                            <td>{{ $tk['ticketTypeName'] ?? '' }}</td>
                                            <td>{{ EventTickets::amount($tk['price'] ?? 0, $cur) }}</td>
                                            <td><code>{{ $tk['code'] ?? '' }}</code></td>
                                            <td><span class="badge {{ $ticketBadge[$ts] ?? 'badge-secondary' }}">{{ in_array($ts, ['valid', 'used', 'refunded', 'canceled'], true) ? trans('lang.event_ticket_state_' . $ts) : $ts }}</span></td>
                                            <td>{{ EventTickets::display($tk['usedAt'] ?? null, $tz) }}</td>
                                            <td>{{ $tk['usedBy'] ?? '' }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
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
