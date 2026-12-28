@extends('layouts.app')
{{-- Car Rental > Withdrawals (R10: a rental company is paid after each rental and withdraws when it wants): the rental
     companies' requests from the Store panel; the admin pays by hand and accepts, or rejects (the amount goes back to its wallet). --}}
@section('content')
@php
    use App\Helpers\Rental;
    use App\Helpers\RentalWithdrawal as RW;
    $trPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('rm.withdrawals.edit', $trPerms, true);
    $badge = ['pending' => 'badge-warning', 'paid' => 'badge-success', 'rejected' => 'badge-danger'];
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_withdrawal_plural')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.rm_withdrawal_plural') }} @if ($pending)<span class="badge badge-warning" id="rm_wd_pending">{{ $pending }} {{ trans('lang.rm_wd_status_pending') }}</span>@endif</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.rm_wd_help') }}</p>
                <form method="GET" action="{{ route('rm.withdrawals') }}" class="form-inline mt-3" id="rm_wd_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (RW::STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.rm_wd_status_' . $s) }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="rm_withdrawals">
                        <thead><tr><th>{{ trans('lang.rm_sent_on') }}</th><th>{{ trans('lang.rm_company') }}</th><th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.rm_wd_method') }}</th><th>{{ trans('lang.status') }}</th><th style="width:300px"></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $w)
                            @php $st = in_array($w['status'] ?? '', RW::STATUSES, true) ? $w['status'] : 'pending'; $a = $companies[$w['companyId'] ?? ''] ?? []; @endphp
                            <tr id="wd_{{ $w['id'] }}">
                                <td class="small">{{ Rental::display($w['createdAt'] ?? null) }}</td>
                                <td>@if (!empty($w['companyId']) && in_array('rm.companies', $trPerms, true))<a href="{{ route('rm.companies.show', $w['companyId']) }}">{{ $a['name'] ?? $w['companyId'] }}</a>@else{{ $a['name'] ?? '' }}@endif
                                    @if (!empty($w['note']))<div class="small text-muted" style="white-space:pre-line">{{ $w['note'] }}</div>@endif</td>
                                <td><strong>{{ Rental::amount($w['amount'] ?? null, $w['currency'] ?? '') }}</strong></td>
                                <td>{{ RW::METHODS[$w['method'] ?? ''] ?? ($w['method'] ?? '') }}
                                    @foreach (RW::detailLines($w) as $line)<div class="small">{{ $line }}</div>@endforeach</td>
                                <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.rm_wd_status_' . $st) }}</span>
                                    @if (!empty($w['adminNote']))<div class="small text-muted">{{ $w['adminNote'] }}</div>@endif
                                    @if (!empty($w['paymentReference']))<div class="small">{{ trans('lang.rm_wd_reference') }}: {{ $w['paymentReference'] }}</div>@endif
                                    @if (($w['decidedAt'] ?? null) instanceof DateTimeInterface)<div class="small text-muted">{{ Rental::display($w['decidedAt']) }}</div>@endif</td>
                                <td>
                                    @if ($st === 'pending' && $canEdit)
                                        <form method="POST" action="{{ route('rm.withdrawals.accept', $w['id']) }}" class="mb-2 tr-wd-accept" onsubmit="return confirm({{ json_encode(trans('lang.rm_wd_accept_confirm')) }})">
                                            @csrf
                                            <input type="text" name="reference" class="form-control form-control-sm mb-1" maxlength="100" placeholder="{{ trans('lang.rm_wd_reference') }}">
                                            <button type="submit" class="btn btn-sm btn-success">{{ trans('lang.rm_wd_accept') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('rm.withdrawals.reject', $w['id']) }}" class="tr-wd-reject">
                                            @csrf
                                            <input type="text" name="note" class="form-control form-control-sm mb-1" maxlength="500" required placeholder="{{ trans('lang.rm_wd_reject_reason') }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('lang.rm_wd_reject') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.rm_wd_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
