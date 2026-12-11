@extends('layouts.app')
@section('content')
{{-- F11 (client, 9-11 Dec 2026): the partners' withdrawal requests. The partner asks in the Partner Panel (Store panel); the
     admin pays it outside Spideli (mobile money, bank, ...) and marks it paid with the reference, which takes the amount out of
     the partner's account in the Finance ledger; or rejects it with a reason. --}}
@php
    use App\Finance\Money;
    $fmtDate = function ($v) { return $v instanceof \DateTimeInterface ? $v->format('d M Y H:i') : ''; };
    $tabs = ['pending' => __('To pay'), 'paid' => __('Paid'), 'rejected' => __('Rejected')];
@endphp
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => __('Partner withdrawals'), 'tab' => 'payments'])
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('finance.payments') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> {{ __('Payouts and receipts') }}</a></div>
        <ul class="nav nav-tabs mb-3">
            @foreach ($tabs as $k => $label)
                <li class="nav-item"><a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('finance.partner_withdrawals', ['status' => $k]) }}">{{ $label }}
                    @if ($k === 'pending' && $pendingCount)<span class="badge badge-warning ml-1">{{ $pendingCount }}</span>@endif</a></li>
            @endforeach
        </ul>
        <div class="card border"><div class="card-body">
            <div class="table-responsive">
            <table class="table table-bordered mb-0" id="pw_table">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Partner') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Pay to') }}</th><th>{{ __('Note') }}</th>
                    <th>{{ $status === 'pending' ? '' : __('Reference / reason') }}</th></tr></thead>
                <tbody>
                @forelse ($rows as $w)
                    @php $d = $w['data']; @endphp
                    <tr>
                        <td>{{ $fmtDate($d['createdAt'] ?? null) }}</td>
                        <td><a href="{{ route('finance.insurance.partners.show', $d['partnerId'] ?? '-') }}">{{ $names[$d['partnerId'] ?? ''] ?? ($d['partnerId'] ?? '') }}</a></td>
                        <td class="text-nowrap"><strong>{{ Money::format((int)($d['amountMinor'] ?? 0), $d['currency'] ?? '') }}</strong></td>
                        <td>{{ $d['methodLabel'] ?? '' }}@if (!empty($d['methodDetails']))<div class="small text-muted" style="white-space:pre-line">{{ $d['methodDetails'] }}</div>@endif</td>
                        <td>{{ $d['note'] ?? '' }}</td>
                        <td style="min-width:280px">
                            @if ($status === 'pending' && $canPay)
                                <form method="POST" action="{{ route('finance.partner_withdrawals.action', [$w['id'], 'pay']) }}" class="form-inline mb-1"
                                      onsubmit="return confirm({{ json_encode(__('Mark this withdrawal paid? The amount leaves the partner\'s account.')) }})">
                                    @csrf<input type="text" name="reference" class="form-control form-control-sm mr-1" maxlength="120" placeholder="{{ __('Payment reference') }}" required>
                                    <button type="submit" class="btn btn-sm btn-success">{{ __('Mark paid') }}</button>
                                </form>
                                <form method="POST" action="{{ route('finance.partner_withdrawals.action', [$w['id'], 'reject']) }}" class="form-inline">
                                    @csrf<input type="text" name="reason" class="form-control form-control-sm mr-1" maxlength="300" placeholder="{{ __('Reason') }}" required>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button>
                                </form>
                            @else
                                {{ $d['paymentReference'] ?? ($d['adminNote'] ?? '') }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">{{ __('No request here.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
