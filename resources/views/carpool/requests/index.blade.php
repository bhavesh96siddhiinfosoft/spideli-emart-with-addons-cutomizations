@extends('layouts.app')
{{-- Carpool > Parcel requests (OF3 b second pass, user 10 Dec; D24, from Quishiba): what senders need to send, and how many
     offers travellers made. Open one to see the offers. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    use App\Http\Controllers\CarpoolRequestController as RC;
    $badge = ['open' => 'badge-primary', 'accepted' => 'badge-success', 'cancelled' => 'badge-secondary', 'expired' => 'badge-light'];
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_parcel_requests')])
    <div class="container-fluid">
        {{-- the panel's list frame (user, 11 Dec, D29: as the Vehicle Make page) --}}
        @include('carpool._frame_head', ['title' => trans('lang.cp_parcel_requests'), 'count' => count($rows), 'ri' => 'ri-inbox-archive-fill', 'countId' => 'cp_req_count'])
        <div class="table-list">
        <div class="card border">
            <div class="card-header d-flex justify-content-between align-items-start flex-wrap border-0" style="gap:10px">
                <div class="card-header-title">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_parcel_requests') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.cp_parcel_requests_help') }}</p>
                </div>
                <form method="GET" action="{{ route('cp.requests') }}" class="form-inline card-header-right" id="cp_req_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (RC::STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.cp_req_' . $s) }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive m-t-10">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="cp_requests" data-empty="{{ trans('lang.cp_no_requests') }}">
                        <thead><tr><th>{{ trans('lang.cp_route') }}</th><th>{{ trans('lang.cp_req_dates') }}</th><th>{{ trans('lang.cp_req_sender') }}</th><th>{{ trans('lang.cp_parcel_item_type') }}</th><th>{{ trans('lang.cp_req_budget') }}</th><th>{{ trans('lang.cp_req_offers') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $r)
                            @php $st = RC::state($r, $now); $unit = ['unit' => in_array($r['unit'] ?? '', Carpool::PARCEL_UNITS, true) ? $r['unit'] : 'kg', 'bagKg' => $r['bagKg'] ?? null]; @endphp
                            <tr id="req_{{ $r['id'] }}">
                                <td><a href="{{ route('cp.requests.show', $r['id']) }}">{{ Carpool::place($r['from'] ?? '') }} → {{ Carpool::place($r['to'] ?? '') }}</a></td>
                                <td class="small" data-order="{{ ($r['dateFrom'] ?? null) instanceof DateTimeInterface ? $r['dateFrom']->getTimestamp() : 0 }}">{{ Carpool::display($r['dateFrom'] ?? null) }}<br>{{ Carpool::display($r['dateTo'] ?? null) }}</td>
                                <td>{{ Carpool::personName($users[$r['senderId'] ?? ''] ?? null) }}</td>
                                <td>{{ $r['categoryTitle'] ?? '' }} · {{ is_numeric($r['quantity'] ?? null) ? Carpool::quantityText($r['quantity'], $unit) : '' }}</td>
                                <td>{{ Carpool::amount($r['budget'] ?? null, $r['currency'] ?? '') }}</td>
                                <td>{{ (int)($offerCounts[$r['id']] ?? 0) }}</td>
                                <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.cp_req_' . $st) }}</span></td>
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
@endsection
@section('scripts')
@include('events._datatable')
@endsection
