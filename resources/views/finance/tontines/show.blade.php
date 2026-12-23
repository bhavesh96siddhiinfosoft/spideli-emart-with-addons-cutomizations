@extends('layouts.app')
@section('content')
@php
    use App\Finance\Money;
    $fmt = function ($v) { return $v instanceof \DateTimeInterface ? $v->setTimezone(new DateTimeZone(config('app.timezone')))->format('Y-m-d') : ''; };
    $cur = $t['currency'] ?? '';
    $status = $t['status'] ?? '';
    // F32: the changes the creator made
    $changeLabels = ['name' => 'Name', 'description' => 'Description', 'rules' => 'Rules', 'contributionAmount' => 'Contribution', 'potAmount' => 'Pot per member', 'durationCycles' => 'Duration', 'frequency' => 'Frequency',
        'membersLimit' => 'Members', 'payoutOrderMethod' => 'Payout order', 'penaltyAmount' => 'Late penalty', 'startDate' => 'Start date'];
    $changeValue = function ($x, $k) use ($cur, $fmt) {
        $v = $x[$k] ?? null;
        return $v instanceof \DateTimeInterface ? $fmt($v) : ($v === null || $v === '' ? '—' : (is_array($v) ? json_encode($v) : (in_array($x['field'] ?? '', ['contributionAmount', 'potAmount', 'penaltyAmount'], true) && is_numeric($v) ? \App\Finance\Money::format((int)$v, $cur) : (string)$v)));
    };
    $active = array_values(array_filter($members, function ($m) { return in_array($m['data']['status'] ?? '', ['active', 'restricted'], true); }));
@endphp
<div class="page-wrapper finance-page tontine-show">
    <style>.tontine-show fieldset{min-width:0;max-width:100%}.tontine-show .row.vendor_payout_create{display:block;max-width:100%}.tontine-show .form-group.row.width-100{width:100%}</style>
    @include('finance._top', ['pageTitle' => $t['name'] ?? __('Tontine'), 'tab' => 'tontines'])
    <div class="container-fluid">
        @if ($lockedBy)<div class="alert alert-warning">{{ __('Another admin is working on this tontine:') }} {{ $lockedBy }}</div>@endif
        <div class="card"><div class="card-body">
        <div class="row vendor_payout_create"><div class="vendor_payout_create-inner">

            <fieldset>
                <legend><i class="mr-3 mdi mdi-account-group"></i>{{ __('Tontine') }}</legend>
                @foreach ([
                    __('Name') => ($t['name'] ?? '') . (!empty($t['demo']) ? ' (demo)' : ''),
                    __('Status') => $status,
                    __('Contribution') => Money::format((int)($t['contributionAmount'] ?? 0), $cur) . ' · ' . ($t['frequency'] ?? ''),
                    __('Members') => count((array)($t['memberIds'] ?? [])) . ' / ' . ($t['membersLimit'] ?? ''),
                    __('Current cycle') => $t['currentCycle'] ?? 0,
                    __('Next due') => $fmt($t['nextDueAt'] ?? null),
                    __('Type') => __(ucfirst($type)),
                    __('Sponsor') => $type === 'group' ? '' : ($sponsor ? (($sponsor['businessProfile']['companyName'] ?? '') ?: trim(($sponsor['firstName'] ?? '') . ' ' . ($sponsor['lastName'] ?? '')))
                        . ' · ' . (($sponsor['businessProfile']['status'] ?? '') === 'approved' ? __('verified') : __('not verified')) : __('missing')),
                    __('Payout order') => $t['payoutOrderMethod'] ?? '',
                    __('Admin commission') => isset($t['commissionPercent']) ? rtrim(rtrim(number_format((float)$t['commissionPercent'], 2, '.', ''), '0'), '.') . ' %' : __('none (created before the commission)'),
                    __('Late penalty') => !empty($t['penaltyAmount']) ? Money::format((int)$t['penaltyAmount'], $cur) . ' · ' . __('days of grace:') . ' ' . (int)($t['penaltyGraceDays'] ?? 0) : __('none'),
                    __('Administrators') => implode(', ', array_map(function ($u) use ($names, $t) { return ($names[$u] ?? $u) . ($u === ($t['createdBy'] ?? '') ? ' (' . __('creator') . ')' : ''); }, $adminIds)),
                    __('Pot per member') => $hasPot ? Money::format(\App\Finance\Groups::tontinePotAmount($t), $cur) : __('what each cycle collects'),
                    __('Duration') => $hasPot ? \App\Finance\Groups::tontineDuration($t) . ' ' . __('cycles')
                        . (($r = \App\Finance\Groups::tontineRounds(count(array_unique((array)($t['memberIds'] ?? []))), \App\Finance\Groups::tontineDuration($t))) > 1 ? ' · ' . $r . ' ' . __('rounds (each member receives the pot once per round)') : '')   // F69
                        : __('one cycle per member'),
                    ($hasPot ? __('Fund') : __('Pot')) => $pot ? Money::format((int)($pot['data']['balance'] ?? 0), $cur) : __('no account'),
                ] as $label => $value)
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ $label }}</label><div class="col-7"><span class="form-control-plaintext">{{ $value !== '' ? $value : '—' }}</span></div></div>
                @endforeach
                @if ($status === 'cancelled')
                <div class="form-group row width-100" id="tontine_deleted"><div class="col-7"><div class="alert alert-warning mb-0">{{ __('Deleted before its first cycle, by') }} {{ $names[$t['cancelledBy'] ?? ''] ?? '—' }} · {{ $fmt($t['cancelledAt'] ?? null) }}@if (!empty($t['cancelReason'])) · {{ $t['cancelReason'] }}@endif</div></div></div>
                @endif
                @if ($previous || $nextRounds)
                <div class="form-group row width-100" id="tontine_rounds"><label class="col-3 control-label">{{ __('Restarts') }}</label><div class="col-7"><span class="form-control-plaintext">
                    @if ($previous){{ __('Restart of') }} <a href="{{ route('finance.tontines.show', $previous['id']) }}">{{ $previous['data']['name'] ?? $previous['id'] }}</a>@endif
                    @foreach ($nextRounds as $r){{ $previous || !$loop->first ? ' · ' : '' }}{{ __('Restarted as') }} <a href="{{ route('finance.tontines.show', $r['id']) }}">{{ $r['data']['name'] ?? $r['id'] }}</a> ({{ $r['data']['status'] ?? '' }})@endforeach
                </span></div></div>
                @endif
                @if (!empty($t['rules']))<div class="form-group row width-100"><label class="col-3 control-label">{{ __('Rules') }}</label><div class="col-7"><span class="form-control-plaintext">{{ $t['rules'] }}</span></div></div>@endif
                <div class="form-group row width-100"><div class="col-7">
                    @if ($flags)
                        <div class="alert alert-danger mb-0"><strong>{{ __('Audit:') }}</strong><ul class="mb-0">@foreach ($flags as $f)<li>{{ $f }}</li>@endforeach</ul></div>
                    @else
                        <div class="alert alert-success mb-0">{{ __('Audit: every cycle\'s collected amount and the pot balance add up.') }}</div>
                    @endif
                </div></div>
            </fieldset>

            <fieldset>
                <legend><i class="mr-3 mdi mdi-calendar-check"></i>{{ __('Cycles and contributions') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>{{ __('Cycle') }}</th><th>{{ __('Due') }}</th><th>{{ __('Beneficiary') }}</th><th>{{ __('Collected') }}</th>@if ($hasPot)<th>{{ __('Fund after the payouts') }}</th>@endif<th>{{ __('Status') }}</th>
                            @foreach ($active as $m)<th class="text-center">{{ $names[$m['data']['userId'] ?? ''] ?? ($m['data']['displayName'] ?? '') }}</th>@endforeach</tr></thead>
                        <tbody>
                        @php $fund = 0; @endphp
                        @forelse ($cycles as $c)
                            @php $d = $c['data']; $late = ($d['dueDate'] ?? null) instanceof \DateTimeInterface && $d['dueDate'] < new \DateTimeImmutable(); @endphp
                            <tr>
                                <td>{{ $d['number'] ?? '' }}</td>
                                <td>{{ $fmt($d['dueDate'] ?? null) }}</td>
                                <td>@if ($hasPot)@foreach (\App\Finance\Groups::tontineBeneficiaries($d) as $b)<div>{{ $names[$b] ?? $b }} @if (isset($payoutBy[$c['id']][$b]))<span class="{{ $payoutBy[$c['id']][$b] === 'paid' ? 'finance-badge-ok' : 'finance-help' }}">{{ $payoutBy[$c['id']][$b] === 'paid' ? __('paid') : __('to approve') }}</span>@endif</div>@endforeach
                                    @else{{ $names[$d['beneficiaryUserId'] ?? ''] ?? '' }}@endif</td>
                                <td class="finance-amount">{{ Money::format((int)($d['collectedAmount'] ?? 0), $cur) }}<div class="finance-help">/ {{ Money::format((int)($d['expectedAmount'] ?? 0), $cur) }}</div></td>
                                @if ($hasPot)@php $fund += (int)($d['expectedAmount'] ?? 0) - count(\App\Finance\Groups::tontineBeneficiaries($d)) * \App\Finance\Groups::tontinePotAmount($t); @endphp<td class="finance-amount">{{ Money::format($fund, $cur) }}</td>@endif
                                <td>{{ $d['status'] ?? '' }}</td>
                                @foreach ($active as $m)
                                    @php $uid = $m['data']['userId'] ?? ''; @endphp
                                    <td class="text-center">
                                        @if (isset($paidBy[$c['id']][$uid]))<span class="finance-badge-ok">{{ __('paid') }}</span>@if (isset($autoPaid[$c['id']][$uid]))<div class="finance-help">{{ __('automatic') }}</div>@endif
                                        @elseif (in_array($d['status'] ?? '', ['collecting', 'payout_pending'], true))<span class="{{ $late ? 'finance-badge-no' : 'finance-help' }}">{{ $late ? __('overdue') : __('not yet') }}</span>
                                        @else<span class="finance-help">—</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">{{ __('No cycle yet (the tontine has not started).') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    </div>
                    <div class="finance-help mt-1">{{ __('"Overdue" is shown, never written: the member can still pay. The daily job sends the overdue notice.') }}</div>
                    @if ($hasPot)<div class="finance-help mt-1">{{ __('Each member receives the pot once (once per round when the cycles are more than the members). A cycle pays its members when everybody has paid; what is left stays in the fund for the next cycles.') }}</div>@endif
                </div></div>
            </fieldset>

            <fieldset>
                <legend><i class="mr-3 mdi mdi-account-multiple"></i>{{ __('Members') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>{{ __('Position') }}</th><th>{{ __('Member') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th><th>{{ __('Automatic payment') }}</th></tr></thead>
                        <tbody>
                        @foreach ($members as $m)
                            @php $d = $m['data']; @endphp
                            <tr><td>{{ $d['payoutPosition'] ?? '' }}</td>
                                <td><a href="{{ route('finance.customers.show', $d['userId'] ?? '') }}">{{ $names[$d['userId'] ?? ''] ?? ($d['displayName'] ?? '') }}</a></td>
                                <td>{{ $d['role'] ?? '' }}</td><td>{{ $d['status'] ?? '' }}@if (($d['status'] ?? '') === 'invited' && !empty($d['reinvitedAt']))<div class="finance-help">{{ __('must accept the changes') }}</div>@endif</td>
                                <td class="autopay">
                                    @php $au = $autopay[$d['userId'] ?? ''] ?? null; @endphp
                                    @if (!$au || ($au['enabled'] ?? false) !== true)<span class="finance-help">{{ $au ? __('stopped') : '—' }}</span>
                                    @else
                                        {{ (int)($au['daysBefore'] ?? 0) === 0 ? __('on the due date') : (int)$au['daysBefore'] . ' ' . __('day(s) before the due date') }} · {{ ($au['source']['type'] ?? '') === 'pocket' ? __('Pocket') . ' ' . ($au['source']['pocketName'] ?? '') : __('Finance wallet') }}
                                        @if (!empty($au['lastResult']))<div class="finance-help">{{ __('Last try') }} {{ $fmt($au['lastAttemptAt'] ?? null) }}: {{ $au['lastResult'] === 'paid' ? __('paid') : __('not paid') . ' (' . __(['insufficient_funds' => 'not enough money', 'amount_changed' => 'the amount changed'][$au['lastReason'] ?? ''] ?? 'account unavailable') . ')' }}</div>@endif
                                    @endif
                                </td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div></div>
            </fieldset>

            @if ($changes)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-pencil"></i>{{ __('Changes before the first cycle') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0" id="tontine_changes">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('By') }}</th><th>{{ __('Change') }}</th><th>{{ __('Members') }}</th></tr></thead>
                        <tbody>
                        @foreach ($changes as $c)
                            @php $d = $c['data']; @endphp
                            <tr><td>{{ $fmt($d['createdAt'] ?? null) }}</td><td>{{ $names[$d['changedBy'] ?? ''] ?? ($d['changedBy'] ?? '') }}</td>
                                <td>@foreach ((array)($d['changes'] ?? []) as $x)@if (is_array($x))<div>{{ __($changeLabels[$x['field'] ?? ''] ?? (string)($x['field'] ?? '')) }}: {{ $changeValue($x, 'from') }} → {{ $changeValue($x, 'to') }}</div>@endif @endforeach</td>
                                <td>{{ !empty($d['termsChanged']) ? __('must accept again') : __('told only') }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    </div>
                </div></div>
            </fieldset>
            @endif

            @if (!empty($t['penaltyAmount']) || $penalties)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-alarm"></i>{{ __('Late penalties') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0" id="tontine_penalties">
                        <thead><tr><th>{{ __('Cycle') }}</th><th>{{ __('Member') }}</th><th>{{ __('For') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($penalties as $p)
                            @php $d = $p['data']; $ps = $d['status'] ?? ''; @endphp
                            <tr>
                                <td>{{ $d['cycleNumber'] ?? '' }}</td>
                                <td><a href="{{ route('finance.customers.show', $d['userId'] ?? '') }}">{{ $names[$d['userId'] ?? ''] ?? ($d['userId'] ?? '') }}</a></td>
                                <td>{{ $names[$d['beneficiaryUserId'] ?? ''] ?? '' }}</td>
                                <td class="finance-amount">{{ Money::format((int)($d['amount'] ?? 0), $d['currency'] ?? $cur) }}</td>
                                <td><span class="{{ $ps === 'paid' ? 'finance-badge-ok' : ($ps === 'owed' ? 'finance-badge-no' : 'finance-help') }}">{{ $ps === 'paid' ? __('paid') : ($ps === 'owed' ? __('owed') : ($ps === 'waived' ? __('cancelled') : $ps)) }}</span>
                                    @if ($ps === 'paid')<div class="finance-help">{{ $fmt($d['paidAt'] ?? null) }} {{ $d['reference'] ?? '' }}</div>@elseif ($ps === 'waived')<div class="finance-help">{{ $d['waivedReason'] ?? '' }}</div>@endif</td>
                                <td>@if ($canManage && $ps === 'owed')
                                    <form method="POST" action="{{ route('finance.tontines.action', [$id, 'waive-penalty']) }}" class="d-flex" onsubmit="return confirm('{{ __('Cancel this penalty?') }}')">@csrf
                                        <input type="hidden" name="penaltyId" value="{{ $p['id'] }}"><input type="text" name="reason" class="form-control form-control-sm mr-1" required placeholder="{{ __('Reason') }}"><button class="btn btn-sm btn-outline-danger">{{ __('Cancel penalty') }}</button></form>
                                @endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ __('No penalty yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    </div>
                    <div class="finance-help mt-1">{{ __('The daily job records a penalty for each member who has not paid after the due date and the days of grace, once per cycle; none when nobody paid. The member pays it in the app, and all of it goes to the member(s) receiving that cycle, in equal shares.') }}</div>
                </div></div>
            </fieldset>
            @endif

            @if ($canManage && $pending)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-cash-check"></i>{{ __('Payout waiting for the panel') }}</legend>
                @foreach ($pending as $p)
                    @php $d = $p['data']; @endphp
                    <div class="form-group row width-100"><div class="col-7">
                        <p>{{ __('Cycle') }} {{ $d['cycleNumber'] ?? '' }}: {{ $names[$d['beneficiaryUserId'] ?? ''] ?? '' }} @if ($hasPot){{ __('is the beneficiary and the only admin, so nobody else can approve it. Approving pays the pot to their wallet; the rest stays in the fund. The tontine moves to the next cycle when every member of this cycle is paid.') }} ({{ Money::format(\App\Finance\Groups::tontinePotAmount($t), $cur) }})
                            @else{{ __('is the beneficiary and the only admin, so nobody else can approve it. Approving pays the cycle\'s collected amount from the pot to their wallet and moves the tontine to the next cycle.') }}@endif
                            @if (!empty($t['commissionPercent'])) {{ __('The tontine\'s admin commission is deducted from it for Spideli.') }}@endif</p>
                        <form method="POST" action="{{ route('finance.tontines.action', [$id, 'approve-payout']) }}" onsubmit="return confirm('{{ __('Approve and pay this payout?') }}')">@csrf
                            <input type="hidden" name="payoutId" value="{{ $p['id'] }}"><button class="btn btn-success">{{ __('Approve and pay') }}</button></form>
                    </div></div>
                @endforeach
            </fieldset>
            @endif

            <fieldset>
                <legend><i class="mr-3 mdi mdi-alert-circle"></i>{{ __('Disputes') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    @forelse ($disputes as $x)
                        @php $d = $x['data']; $openD = in_array($d['status'] ?? '', ['open', 'under_review'], true); @endphp
                        <div class="border rounded p-2 mb-2">
                            <strong>{{ $d['subject'] ?? '' }}</strong> <span class="finance-help">· {{ $d['status'] ?? '' }} · {{ $fmt($d['createdAt'] ?? null) }}</span>
                            <div>{{ $d['description'] ?? '' }}</div>
                            <div class="finance-help">{{ __('Raised by') }} {{ $names[$d['raisedBy'] ?? ''] ?? '' }}@if (!empty($d['againstUserId'])) · {{ __('against') }} {{ $names[$d['againstUserId']] ?? $d['againstUserId'] }}@endif</div>
                            @if (!empty($d['resolution']))<div class="mt-1"><em>{{ $d['resolution'] }}</em></div>@endif
                            @if ($canManage && $openD)
                                <form method="POST" action="{{ route('finance.tontines.action', [$id, 'dispute']) }}" class="mt-2">@csrf
                                    <input type="hidden" name="disputeId" value="{{ $x['id'] }}">
                                    @if (($d['status'] ?? '') === 'open')<button name="decision" value="review" class="btn btn-sm btn-primary mb-2">{{ __('Start review') }}</button>@endif
                                    <textarea name="reason" class="form-control mb-1" rows="2" placeholder="{{ __('Resolution (the members see it)') }}"></textarea>
                                    @if (!empty($d['againstUserId']))
                                        <div class="form-check"><input type="checkbox" id="rm-{{ $x['id'] }}" name="restrictMember" value="1"><label class="control-label" for="rm-{{ $x['id'] }}">{{ __('Restrict that member in this tontine (when resolved)') }}</label></div>
                                    @endif
                                    <button name="decision" value="resolved" class="btn btn-sm btn-success">{{ __('Resolve') }}</button>
                                    <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="finance-help mb-0">{{ __('No dispute.') }}</p>
                    @endforelse
                </div></div>
            </fieldset>

            @if ($canManage && in_array($status, ['active', 'suspended'], true))
            <fieldset>
                <legend><i class="mr-3 mdi mdi-pause-circle"></i>{{ $status === 'active' ? __('Suspend') : __('Resume') }}</legend>
                <form method="POST" action="{{ route('finance.tontines.action', [$id, $status === 'active' ? 'suspend' : 'resume']) }}" onsubmit="return confirm('{{ $status === 'active' ? __('Suspend this tontine?') : __('Resume this tontine?') }}')">@csrf
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ __('Reason') }}<span class="required-field"></span></label><div class="col-7"><input type="text" name="reason" class="form-control" required></div></div>
                    <div class="form-group row width-50"><div class="col-7 pt-4"><button class="btn {{ $status === 'active' ? 'btn-danger' : 'btn-primary' }}">{{ $status === 'active' ? __('Suspend') : __('Resume') }}</button></div></div>
                </form>
            </fieldset>
            @endif

        </div></div>
        <div class="form-group col-12 text-center btm-btn">
            <a href="{{ route('finance.tontines') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ __('Back') }}</a>
        </div>
        </div></div>
    </div>
</div>
@endsection
