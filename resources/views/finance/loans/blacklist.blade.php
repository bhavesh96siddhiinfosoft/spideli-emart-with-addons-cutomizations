@extends('layouts.app')
{{-- F24 (client, 8 Dec 2026): the tontine blacklist. A member who did not repay a loan of their tontine (marked defaulted) is
     on it, seen by that tontine's members only, until the debt is repaid (lifted by the daily job) or an admin lifts it. --}}
@section('content')
@php
    $tabs = ['review' => __('To review'), 'voting' => __('Voting'), 'funding' => __('Funding'), 'active' => __('Active and overdue'), 'closed' => __('Closed')];
    $fmt = function ($v) { return $v instanceof \DateTimeInterface ? $v->setTimezone(new DateTimeZone(config('app.timezone')))->format('Y-m-d') : ''; };
@endphp
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => __('Member loans'), 'tab' => 'loans'])
    <div class="container-fluid">
        <div class="payment-top-tab mb-3">
            <ul class="nav nav-tabs card-header-tabs align-items-end">
                @foreach ($tabs as $k => $label)
                    <li class="nav-item"><a class="nav-link" href="{{ route('finance.loans', ['tab' => $k]) }}">{{ $label }}</a></li>
                @endforeach
                <li class="nav-item"><a class="nav-link active" href="{{ route('finance.loans.blacklist') }}">{{ __('Blacklist') }}
                    @if (count($rows))<span class="badge badge-danger ml-1">{{ count($rows) }}</span>@endif</a></li>
            </ul>
        </div>
        <div class="card border mb-4">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-1 h4">{{ __('Blacklist') }}</h3>
                <p class="mb-0 text-dark-2">{{ __('Members who did not repay a loan of their tontine: when a group loan is marked defaulted, its borrower is put on the blacklist of that tontine, seen by its members only, so that nobody there lends to them again. They come off it by themselves once the loan is repaid and nothing is owed to a guarantor (checked every day), or when you remove them.') }}</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="financeBlacklistTable">
                        <thead><tr><th>{{ __('Since') }}</th><th>{{ __('Member') }}</th><th>{{ __('Tontine') }}</th><th>{{ __('Loan') }}</th>@if ($canManage)<th style="width:30%">{{ __('Remove') }}</th>@endif</tr></thead>
                        <tbody>
                        @forelse ($rows as $r)
                            @php $d = $r['data']; @endphp
                            <tr>
                                <td>{{ $fmt($d['since'] ?? null) }}</td>
                                <td>{{ $d['displayName'] ?? '' }} <small class="text-muted">{{ $d['userId'] ?? '' }}</small></td>
                                <td>@if (!empty($d['tontineId']))<a href="{{ route('finance.tontines.show', $d['tontineId']) }}">{{ $d['tontineName'] ?: $d['tontineId'] }}</a>@endif</td>
                                <td>@if (!empty($d['loanId']))<a href="{{ route('finance.loans.show', $d['loanId']) }}">{{ __('Open the loan') }}</a>@endif</td>
                                @if ($canManage)
                                <td>
                                    <form method="POST" action="{{ route('finance.loans.blacklist.lift', $r['id']) }}" class="d-flex" onsubmit="return confirm('{{ __('Remove this member from the blacklist of the tontine?') }}')">@csrf
                                        <input type="text" name="reason" class="form-control form-control-sm mr-1" placeholder="{{ __('Reason') }}" required maxlength="300">
                                        <button class="btn btn-sm btn-outline-danger text-nowrap">{{ __('Remove') }}</button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 5 : 4 }}" class="text-muted">{{ __('Nobody is on the blacklist.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
