@extends('layouts.app')
@section('content')
{{-- F11 (client, 9-11 Dec 2026): one partner. Its company details, the owner and staff accounts (Partner Panel, Store panel),
     the two documents to approve, the approval of the company, Spideli's commission, switching it off, its balances and its
     withdrawal requests. --}}
@php
    use App\Finance\Partners;
    use App\Finance\Money;
    $typeNames = ['insurance' => __('Insurance company'), 'finance' => __('Finance company'), 'project' => __('Project management company')];
    $statusNames = ['admin' => __('Made in the admin'), 'pending' => __('Waiting for approval'), 'approved' => __('Approved'), 'refused' => __('Refused'), 'off' => __('Switched off')];
    $statusBadges = ['admin' => 'badge-info', 'pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger', 'off' => 'badge-secondary'];
    $docBadges = ['missing' => 'badge-secondary', 'pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger'];
    $docNames = ['missing' => __('Not sent'), 'pending' => __('To check'), 'approved' => __('Approved'), 'refused' => __('Refused')];
    $wdBadges = ['pending' => 'badge-warning', 'paid' => 'badge-success', 'rejected' => 'badge-danger'];
    $fmtDate = function ($v) { return $v instanceof \DateTimeInterface ? $v->format('d M Y H:i') : ''; };
    $signedUp = !empty($p['authorId']);
    $ver = (string)($p['verification']['status'] ?? 'pending');
@endphp
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => $p['name'] ?? __('Partner'), 'tab' => 'insurance'])
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('finance.insurance.partners') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> {{ __('Partners') }}</a></div>
        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4"><div class="card-body">
                    <h4 class="mb-3">{{ $p['name'] ?? '' }} <span class="badge {{ $statusBadges[$status] }}" id="pt_status">{{ $statusNames[$status] }}</span></h4>
                    <table class="table table-sm mb-0" id="pt_company">
                        <tr><th style="width:40%">{{ __('Kind of partner') }}</th><td>{{ $typeNames[Partners::type($p)] }}</td></tr>
                        <tr><th>{{ __('Legal name') }}</th><td>{{ $p['legalName'] ?? '' }}</td></tr>
                        <tr><th>{{ __('Registration number') }}</th><td>{{ $p['registrationNumber'] ?? '' }}</td></tr>
                        <tr><th>{{ __('Licence number') }}</th><td>{{ $p['licenceNumber'] ?? '' }}</td></tr>
                        <tr><th>{{ __('E-mail') }}</th><td>{{ $p['email'] ?? '' }}</td></tr>
                        <tr><th>{{ __('Phone') }}</th><td>{{ trim(($p['phone']['countryCode'] ?? '') . ' ' . ($p['phone']['phoneNumber'] ?? '')) }}</td></tr>
                        <tr><th>{{ __('Address') }}</th><td>{{ trim(($p['address'] ?? '') . (($p['city'] ?? '') !== '' ? ', ' . $p['city'] : '')) }}</td></tr>
                        <tr><th>{{ __('Country') }}</th><td>{{ $p['country'] ?? '' }}</td></tr>
                        <tr><th>{{ __('Contact') }}</th><td>{{ $p['contact'] ?? '' }}</td></tr>
                        <tr><th>{{ __('Regions') }}</th><td>{{ implode(', ', array_map(function ($id) use ($regionNames) { return $regionNames[$id] ?? $id; }, (array)($p['regionIds'] ?? []))) }}</td></tr>
                        <tr><th>{{ __('Signed up') }}</th><td>{{ $signedUp ? $fmtDate($p['createdAt'] ?? null) : __('No: made in the admin, no sign-in') }}</td></tr>
                    </table>
                </div></div>

                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">{{ __('Spideli commission') }}</h5>
                    <p class="text-muted small">{{ __('Taken on each sale of this partner (phases 2-4). Blank = the general percentage of the Finance settings.') }}</p>
                    @if ($canManage)
                        <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'commission']) }}" class="form-inline" id="pt_commission_form">
                            @csrf
                            <input type="text" name="commissionPercent" class="form-control mr-2" style="width:140px" inputmode="decimal" value="{{ old('commissionPercent', $p['commissionPercent'] ?? '') }}" placeholder="{{ __('General') }}" aria-label="{{ __('Spideli commission (%)') }}"> %
                            <button type="submit" class="btn btn-primary ml-2">{{ __('Save') }}</button>
                        </form>
                    @else
                        <p class="mb-0">{{ isset($p['commissionPercent']) ? $p['commissionPercent'] . ' %' : __('General') }}</p>
                    @endif
                </div></div>

                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">{{ __('Balances') }}</h5>
                    @forelse ($balances as $cur => $minor)
                        <div class="d-flex justify-content-between border-bottom py-1"><span>{{ $cur }}</span><strong>{{ Money::format($minor, $cur) }}</strong></div>
                    @empty
                        <p class="text-muted mb-0" id="pt_no_balance">{{ __('Nothing earned yet: the partner\'s sales are paid into its account from phase 2.') }}</p>
                    @endforelse
                </div></div>
            </div>

            <div class="col-lg-6">
                @if ($signedUp)
                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">{{ __('Documents') }}</h5>
                    <table class="table table-bordered table-sm" id="pt_docs">
                        <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($docs['rows'] as $d)
                            <tr>
                                <td>{{ __($d['name']) }}@if ($d['url'] !== '')<div><a href="{{ $d['url'] }}" target="_blank" rel="noopener">{{ __('View') }}</a></div>@endif</td>
                                <td><span class="badge {{ $docBadges[$d['status']] ?? 'badge-secondary' }}">{{ $docNames[$d['status']] ?? $d['status'] }}</span>
                                    @if ($d['status'] === 'refused' && $d['reason'] !== '')<div class="small text-danger">{{ $d['reason'] }}</div>@endif
                                    @if ($fmtDate($d['uploadedAt']))<div class="small text-muted">{{ $fmtDate($d['uploadedAt']) }}</div>@endif</td>
                                <td>
                                    @if ($canManage && $d['url'] !== '')
                                        <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'document']) }}" class="mb-1">
                                            @csrf<input type="hidden" name="key" value="{{ $d['key'] }}"><input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success" {{ $d['status'] === 'approved' ? 'disabled' : '' }}>{{ __('Approve') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'document']) }}" class="form-inline">
                                            @csrf<input type="hidden" name="key" value="{{ $d['key'] }}"><input type="hidden" name="decision" value="refuse">
                                            <input type="text" name="reason" class="form-control form-control-sm mr-1" maxlength="300" placeholder="{{ __('Reason') }}" required>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Refuse') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>

                    <h5 class="mt-4 mb-2">{{ __('Approval of the company') }}</h5>
                    @if ($ver === 'refused' && !empty($p['verification']['reason']))<div class="alert alert-danger py-2">{{ $p['verification']['reason'] }}</div>@endif
                    <p class="text-muted small">{{ __('Until it is approved the partner can sign in, send its documents and complete its company, but cannot sell or withdraw.') }}</p>
                    @if ($canManage)
                        <div class="d-flex flex-wrap" style="gap:8px">
                            <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'verify']) }}" id="pt_approve_form">
                                @csrf<input type="hidden" name="decision" value="approve">
                                <button type="submit" class="btn btn-success" {{ !$docs['complete'] || $ver === 'approved' ? 'disabled' : '' }} title="{{ $docs['complete'] ? '' : __('Approve both documents first.') }}">{{ __('Approve the company') }}</button>
                            </form>
                            @if ($ver !== 'pending')
                            <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'verify']) }}">
                                @csrf<input type="hidden" name="decision" value="reset">
                                <button type="submit" class="btn btn-outline-secondary">{{ __('Set back to pending') }}</button>
                            </form>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'verify']) }}" class="form-inline mt-2" id="pt_refuse_form">
                            @csrf<input type="hidden" name="decision" value="refuse">
                            <input type="text" name="reason" class="form-control mr-2" style="min-width:260px" maxlength="300" placeholder="{{ __('Reason the partner reads') }}" required>
                            <button type="submit" class="btn btn-outline-danger">{{ __('Refuse the company') }}</button>
                        </form>
                    @endif
                </div></div>
                @endif

                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">{{ __('Accounts (Partner Panel)') }}</h5>
                    <table class="table table-sm table-bordered mb-0" id="pt_accounts">
                        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('E-mail') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($accounts as $uid => $a)
                            <tr><td>{{ trim(($a['firstName'] ?? '') . ' ' . ($a['lastName'] ?? '')) }}</td><td>{{ $a['email'] ?? '' }}</td>
                                <td>{{ ($a['role'] ?? '') === 'partner' ? __('Owner') : __('Staff') }}</td>
                                <td>{{ ($a['active'] ?? true) === false ? __('Switched off') : __('Active') }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ __('No sign-in account: this partner was made in the admin.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    @if ($canManage && $signedUp)
                        <form method="POST" action="{{ route('finance.insurance.partners.action', [$id, 'active']) }}" class="mt-3" id="pt_active_form"
                              onsubmit="return confirm({{ json_encode($status === 'off' ? __('Switch this partner back on? Its accounts can sign in again.') : __('Switch this partner off? Its owner and staff can no longer sign in.')) }})">
                            @csrf<input type="hidden" name="value" value="{{ $status === 'off' ? '1' : '0' }}">
                            <button type="submit" class="btn {{ $status === 'off' ? 'btn-success' : 'btn-outline-danger' }}">{{ $status === 'off' ? __('Switch on') : __('Switch off') }}</button>
                        </form>
                    @endif
                </div></div>
            </div>
        </div>

        <div class="card mb-4"><div class="card-body">
            <h5 class="mb-3">{{ __('Withdrawal requests') }}</h5>
            <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0" id="pt_withdrawals">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid to') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reference / reason') }}</th></tr></thead>
                <tbody>
                @forelse ($withdrawals as $w)
                    @php $wd = $w['data']; @endphp
                    <tr><td>{{ $fmtDate($wd['createdAt'] ?? null) }}</td><td>{{ Money::format((int)($wd['amountMinor'] ?? 0), $wd['currency'] ?? '') }}</td>
                        <td>{{ $wd['methodLabel'] ?? ($wd['method'] ?? '') }}</td>
                        <td><span class="badge {{ $wdBadges[$wd['status'] ?? ''] ?? 'badge-secondary' }}">{{ $wd['status'] ?? '' }}</span></td>
                        <td>{{ $wd['paymentReference'] ?? ($wd['adminNote'] ?? '') }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-muted">{{ __('No withdrawal request.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            @if (in_array('finance.payments', json_decode(session('user_permissions') ?? '[]', true) ?: [], true))
                <a href="{{ route('finance.partner_withdrawals') }}" class="btn btn-sm btn-outline-primary mt-2">{{ __('Pay or reject the requests') }}</a>
            @endif
        </div></div>
    </div>
</div>
@endsection
