@extends('layouts.app')
{{-- Carpool > Parcel requests > a request (OF3 b second pass, D24): the sender's need and the travellers' offers; the
     admin may close an open request (nothing is paid until the sender accepts an offer). --}}
@section('content')
@php
    use App\Helpers\Carpool;
    use App\Http\Controllers\CarpoolRequestController as RC;
    $st = RC::state($req, $now);
    $cur = (string)($req['currency'] ?? '');
    $unit = ['unit' => in_array($req['unit'] ?? '', Carpool::PARCEL_UNITS, true) ? $req['unit'] : 'kg', 'bagKg' => $req['bagKg'] ?? null];
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $oBadge = ['pending' => 'badge-warning', 'accepted' => 'badge-success', 'declined' => 'badge-secondary', 'withdrawn' => 'badge-light'];
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => Carpool::place($req['from'] ?? '') . ' → ' . Carpool::place($req['to'] ?? ''), 'crumbs' => [trans('lang.cp_parcel_requests') => route('cp.requests')]])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <ul class="list-unstyled mb-0" id="cp_req_details">
                    <li><strong>{{ trans('lang.cp_req_sender') }}:</strong> {{ Carpool::personName($users[$req['senderId'] ?? ''] ?? null) }}</li>
                    <li><strong>{{ trans('lang.cp_req_dates') }}:</strong> {{ Carpool::display($req['dateFrom'] ?? null) }} – {{ Carpool::display($req['dateTo'] ?? null) }}</li>
                    <li><strong>{{ trans('lang.cp_parcel_item_type') }}:</strong> {{ $req['categoryTitle'] ?? '' }} · {{ is_numeric($req['quantity'] ?? null) ? Carpool::quantityText($req['quantity'], $unit) : '' }}</li>
                    @if (!empty($req['contents']))<li><strong>{{ trans('lang.cp_req_contents') }}:</strong> {{ mb_substr((string)$req['contents'], 0, 300) }}</li>@endif
                    @if (is_numeric($req['budget'] ?? null))<li><strong>{{ trans('lang.cp_req_budget') }}:</strong> {{ Carpool::amount($req['budget'], $cur) }}</li>@endif
                    <li><strong>{{ trans('lang.status') }}:</strong> {{ trans('lang.cp_req_' . $st) }}@if (!empty($req['cancelReason'])) · {{ $req['cancelReason'] }}@endif
                        @if (!empty($req['bookingId'])) · {{ trans('lang.cp_req_booking') }} {{ $req['bookingId'] }}@endif</li>
                </ul>
                @if ($st === 'open' && in_array('cp.rides.edit', $cpPerms, true))
                    <form method="POST" action="{{ route('cp.requests.cancel', $req['id']) }}" class="form-inline mt-3" id="cp_req_close">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm mr-2" maxlength="300" required placeholder="{{ trans('lang.cp_req_close_reason') }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('lang.cp_req_close') }}</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.cp_req_offers') }}</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="cp_offers" data-empty="{{ trans('lang.cp_no_offers') }}">
                        <thead><tr><th>{{ trans('lang.cp_req_traveller') }}</th><th>{{ trans('lang.cp_ride') }}</th><th>{{ trans('lang.cp_price') }}</th><th>{{ trans('lang.cp_req_note') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.cp_booked_on') }}</th></tr></thead>
                        <tbody>
                        @foreach ($offers as $o)
                            @php $os = array_key_exists($o['status'] ?? '', $oBadge) ? $o['status'] : 'pending'; @endphp
                            <tr id="offer_{{ $o['id'] }}">
                                <td>{{ Carpool::personName($users[$o['travellerId'] ?? ''] ?? null) }}</td>
                                <td>@if (!empty($o['rideId']))<a href="{{ route('cp.rides.show', $o['rideId']) }}">{{ $o['rideId'] }}</a>@endif</td>
                                <td>{{ Carpool::amount($o['price'] ?? null, $o['currency'] ?? $cur) }}</td>
                                <td class="small">{{ mb_substr((string)($o['note'] ?? ''), 0, 300) }}</td>
                                <td><span class="badge {{ $oBadge[$os] }}">{{ trans('lang.cp_offer_' . $os) }}</span></td>
                                <td class="small" data-order="{{ ($o['createdAt'] ?? null) instanceof DateTimeInterface ? $o['createdAt']->getTimestamp() : 0 }}">{{ Carpool::display($o['createdAt'] ?? null) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@endsection
