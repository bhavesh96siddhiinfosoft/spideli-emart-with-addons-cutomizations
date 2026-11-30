@extends('layouts.app')
{{-- F5: Event Management > Organizer payouts (paid by hand, recorded here), laid out like the Stores list. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canPay = in_array('event.payouts.create', $eventPerms);
    $sum = function ($key) use ($rows) {
        $t = [];
        foreach ($rows as $r) { $t[$r['currency']] = ($t[$r['currency']] ?? 0) + $r[$key]; }
        ksort($t);
        return $t ? implode('<br>', array_map(function ($c) use ($t) { return e(EventTickets::amount($t[$c], $c)); }, array_keys($t))) : '0';
    };
    $owedCount = count(array_filter($rows, function ($r) { return $r['owed'] > 0; }));
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_payouts')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'wallet.png', 'title' => trans('lang.event_payouts'), 'count' => count($rows), 'stats' => [
            [$sum('earned'), trans('lang.event_organizer_share'), 'events/org_share.png', 'bg--1'],
            [$sum('paid'), trans('lang.event_payout_paid'), 'total_payment.png', 'bg--5'],
            [$sum('owed'), trans('lang.event_payout_owed'), 'remaining_payment.png', 'bg--8'],
            [e($owedCount), trans('lang.event_payout_organizers_owed'), 'events/org_to_pay.png', 'bg--6'],
        ]])
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_payout_balances') }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.event_payouts_help') }}</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table id="eventPayoutBalances" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.event_no_sales') }}">
                                    <thead><tr>
                                        @if ($canPay)<th class="no-sort">{{ trans('lang.actions') }}</th>@endif
                                        <th>{{ trans('lang.event_organizer') }}</th><th>{{ trans('lang.event_region') }}</th><th>{{ trans('lang.event_orders_word') }}</th>
                                        <th>{{ trans('lang.event_organizer_share') }}</th><th>{{ trans('lang.event_payout_paid') }}</th><th>{{ trans('lang.event_payout_owed') }}</th>
                                    </tr></thead>
                                    <tbody>
                                    @foreach ($rows as $r)
                                        <tr>
                                            @if ($canPay)
                                                <td><span class="action-btn">@if ($r['owed'] > 0)
                                                    <a href="javascript:void(0)" class="record-payout" data-toggle="modal" data-target="#recordPayoutModal"
                                                       data-organizer="{{ $r['organizerId'] }}" data-region="{{ $r['regionId'] }}" data-owed="{{ $r['owed'] }}"
                                                       data-label="{{ $r['organizerName'] }} · {{ $r['regionName'] }}" data-owed-text="{{ EventTickets::amount($r['owed'], $r['currency']) }}"
                                                       title="{{ trans('lang.event_payout_record') }}"><i class="mdi mdi-cash-multiple"></i></a>
                                                @endif</span></td>
                                            @endif
                                            <td>{{ $r['organizerName'] }}</td>
                                            <td>{{ $r['regionName'] }}</td>
                                            <td>{{ $r['orders'] }}</td>
                                            <td data-order="{{ $r['earned'] }}">{{ EventTickets::amount($r['earned'], $r['currency']) }}</td>
                                            <td data-order="{{ $r['paid'] }}">{{ EventTickets::amount($r['paid'], $r['currency']) }}</td>
                                            <td data-order="{{ $r['owed'] }}"><strong>{{ EventTickets::amount($r['owed'], $r['currency']) }}</strong></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_payout_history') }}</h3>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table id="eventPayoutHistory" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.event_payout_none') }}">
                                    <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.event_organizer') }}</th><th>{{ trans('lang.event_region') }}</th><th>{{ trans('lang.amount') }}</th>
                                        <th>{{ trans('lang.event_payout_reference') }}</th><th>{{ trans('lang.event_payout_note') }}</th><th>{{ trans('lang.event_checkin_by') }}</th></tr></thead>
                                    <tbody>
                                    @foreach ($history as $h)
                                        <tr><td data-order="{{ ($h['createdAt'] ?? null) instanceof \DateTimeInterface ? $h['createdAt']->getTimestamp() : 0 }}">{{ EventTickets::display($h['createdAt'] ?? null) }}</td>
                                            <td>{{ $h['organizerName'] ?? '' }}</td><td>{{ $h['regionName'] ?? '' }}</td>
                                            <td>{{ EventTickets::amount($h['amount'] ?? 0, $h['currency'] ?? '') }}</td><td>{{ $h['reference'] ?? '' }}</td><td>{{ $h['note'] ?? '' }}</td><td>{{ $h['createdBy'] ?? '' }}</td></tr>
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

@if ($canPay)
<div class="modal fade" id="recordPayoutModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('event-payouts.store') }}" class="event-payout-form">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ trans('lang.event_payout_record') }} <span id="payout_label"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="organizerId" id="payout_organizer">
                    <input type="hidden" name="regionId" id="payout_region">
                    <div class="form-group">
                        <label class="form-label">{{ trans('lang.amount') }} <span class="text-muted small">({{ trans('lang.event_payout_owed') }}: <span id="payout_owed_text"></span>)</span></label>
                        <input type="number" name="amount" id="payout_amount" class="form-control" min="0.01" step="any" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ trans('lang.event_payout_reference') }}</label>
                        <input type="text" name="reference" class="form-control" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ trans('lang.event_payout_note') }}</label>
                        <input type="text" name="note" class="form-control" maxlength="300">
                    </div>
                    <p class="text-muted small mb-0">{{ trans('lang.event_payout_confirm') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">{{ trans('lang.event_payout_save') }}</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('lang.cancel') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
@section('scripts')
@include('events._datatable')
<script type="text/javascript">
    $(document).on('click', '.record-payout', function () {
        var $b = $(this);
        $('#payout_organizer').val($b.data('organizer'));
        $('#payout_region').val($b.data('region'));
        $('#payout_amount').val($b.data('owed')).attr('max', $b.data('owed'));
        $('#payout_label').text('- ' + $b.data('label'));
        $('#payout_owed_text').text($b.data('owed-text'));
    });
</script>
@endsection
