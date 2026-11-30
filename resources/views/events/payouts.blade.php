@extends('layouts.app')
{{-- F5: Event Management > Organizer payouts (paid by hand, recorded here). --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canPay = in_array('event.payouts.create', $eventPerms);
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_payouts'), 'tab' => 'payouts'])
    <div class="container-fluid">
        <div class="card border mb-4">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-1 h4">{{ trans('lang.event_payouts') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.event_payouts_help') }}</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="eventPayoutBalances">
                        <thead><tr><th>{{ trans('lang.event_organizer') }}</th><th>{{ trans('lang.event_region') }}</th><th>{{ trans('lang.event_orders_word') }}</th>
                            <th>{{ trans('lang.event_organizer_share') }}</th><th>{{ trans('lang.event_payout_paid') }}</th><th>{{ trans('lang.event_payout_owed') }}</th>
                            @if ($canPay)<th>{{ trans('lang.event_payout_record') }}</th>@endif</tr></thead>
                        <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td>{{ $r['organizerName'] }}</td>
                                <td>{{ $r['regionName'] }}</td>
                                <td>{{ $r['orders'] }}</td>
                                <td>{{ EventTickets::amount($r['earned'], $r['currency']) }}</td>
                                <td>{{ EventTickets::amount($r['paid'], $r['currency']) }}</td>
                                <td><strong>{{ EventTickets::amount($r['owed'], $r['currency']) }}</strong></td>
                                @if ($canPay)
                                    <td>
                                        @if ($r['owed'] > 0)
                                            <form method="POST" action="{{ route('event-payouts.store') }}" class="form-inline event-payout-form">
                                                @csrf
                                                <input type="hidden" name="organizerId" value="{{ $r['organizerId'] }}">
                                                <input type="hidden" name="regionId" value="{{ $r['regionId'] }}">
                                                <input type="number" name="amount" class="form-control form-control-sm mr-1 mb-1" min="0.01" max="{{ $r['owed'] }}" step="any" value="{{ $r['owed'] }}" required style="width:120px">
                                                <input type="text" name="reference" class="form-control form-control-sm mr-1 mb-1" maxlength="120" placeholder="{{ trans('lang.event_payout_reference') }}" style="width:150px">
                                                <input type="text" name="note" class="form-control form-control-sm mr-1 mb-1" maxlength="300" placeholder="{{ trans('lang.event_payout_note') }}" style="width:150px">
                                                <button type="submit" class="btn btn-sm btn-primary mb-1" onclick="return confirm({{ json_encode(trans('lang.event_payout_confirm')) }})">{{ trans('lang.event_payout_save') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canPay ? 7 : 6 }}" class="text-muted">{{ trans('lang.event_no_sales') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="card border">
            <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_payout_history') }} <span class="counter ml-2">{{ count($history) }}</span></h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="eventPayoutHistory">
                        <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.event_organizer') }}</th><th>{{ trans('lang.event_region') }}</th><th>{{ trans('lang.amount') }}</th>
                            <th>{{ trans('lang.event_payout_reference') }}</th><th>{{ trans('lang.event_payout_note') }}</th><th>{{ trans('lang.event_checkin_by') }}</th></tr></thead>
                        <tbody>
                        @forelse ($history as $h)
                            <tr><td>{{ EventTickets::display($h['createdAt'] ?? null) }}</td><td>{{ $h['organizerName'] ?? '' }}</td><td>{{ $h['regionName'] ?? '' }}</td>
                                <td>{{ EventTickets::amount($h['amount'] ?? 0, $h['currency'] ?? '') }}</td><td>{{ $h['reference'] ?? '' }}</td><td>{{ $h['note'] ?? '' }}</td><td>{{ $h['createdBy'] ?? '' }}</td></tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">{{ trans('lang.event_payout_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
