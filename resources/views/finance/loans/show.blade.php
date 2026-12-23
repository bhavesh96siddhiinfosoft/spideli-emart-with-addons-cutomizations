@extends('layouts.app')
@section('content')
@php
    use App\Finance\Money;
    $fmt = function ($v) { return $v instanceof \DateTimeInterface ? $v->setTimezone(new DateTimeZone(config('app.timezone')))->format('Y-m-d H:i') : ''; };
    $day = function ($v) { return $v instanceof \DateTimeInterface ? $v->setTimezone(new DateTimeZone(config('app.timezone')))->format('Y-m-d') : ''; };
    $cur = $l['currency'] ?? '';
    $status = $l['status'] ?? '';
    $eligible = count((array)($l['eligibleVoterIds'] ?? []));
    $yes = (int)($l['votes']['yes'] ?? 0); $no = (int)($l['votes']['no'] ?? 0); $cast = $yes + $no;
    $a = $assessment ?: $suggestion;
    $owedTotal = array_sum(array_filter($owed, function ($v) { return $v > 0; }));
    $owedTotal += array_sum($withheld ?? []);   // F18: Spideli's withheld parts are posted by the same action
@endphp
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => __('Member loan'), 'tab' => 'loans'])
    <div class="container-fluid">
        @if ($lockedBy)<div class="alert alert-warning">{{ __('Another admin is working on this loan:') }} {{ $lockedBy }}</div>@endif
        @if (!empty($blacklisted)){{-- F24 --}}
            <div class="alert alert-danger">{{ __('The borrower is on the blacklist of this tontine since') }} {{ $day($blacklisted['since'] ?? null) }}:
                {{ __('its members see it and cannot lend to them. They come off it once the loan is repaid.') }}
                <a href="{{ route('finance.loans.blacklist') }}">{{ __('Blacklist') }}</a></div>
        @endif
        <div class="card"><div class="card-body">
        <div class="row vendor_payout_create"><div class="vendor_payout_create-inner">

            <fieldset>
                <legend><i class="mr-3 mdi mdi-hand-coin"></i>{{ __('Loan') }}</legend>
                @foreach ([
                    __('Borrower') => ($names[$l['borrowerId'] ?? ''] ?? '') . (!empty($l['demo']) ? ' (demo)' : ''),
                    __('Status') => $status . ($stuck ? ' · ' . __('stuck') : ''),
                    __('Group') => $l['groupName'] ?? '',
                    __('Approved') => !empty($l['approvedAt']) ? $fmt($l['approvedAt']) : null,
                    __('Amount') => Money::format((int)($l['amount'] ?? 0), $cur),
                    __('Duration') => ($bTerms = \App\Finance\Loans::borrowerTerms($l)) ? null : ($l['durationMonths'] ?? '') . ' ' . __('months') . ' · ' . ($l['repaymentFrequency'] ?? ''),
                    {{-- F38: the terms the borrower chose --}}
                    __('Repayment (chosen by the borrower)') => $bTerms ? (is_int($bTerms['duration']) ? $bTerms['duration'] . ' ' . __('month(s)') . ' · ' : ($bTerms['duration'] === 'custom' ? __('custom date') . ' · ' : '')) . $bTerms['installments'] . ' ' . __('instalment(s)') . ' · ' . __('last on') . ' ' . ($day($bTerms['finalDate']) ?: '—') : null,
                    {{-- F73: a year, or once on the amount --}}
                    __('Interest') => is_numeric($l['interestPercent'] ?? null) ? rtrim(rtrim(number_format((float)$l['interestPercent'], 2, '.', ''), '0'), '.') . ' % ' . (\App\Finance\Loans::interestType($l) === 'one_time' ? __('once, on the amount (whatever the duration)') : __('a year')) . ($bTerms ? ' · ' . __('proposed by the borrower') : '') : null,
                    __('Purpose') => $l['purpose'] ?? '',
                    __('Funded') => Money::format((int)($l['fundedAmount'] ?? 0), $cur),
                    __('Outstanding') => Money::format((int)($l['outstandingAmount'] ?? 0), $cur) . ' · ' . __('repaid') . ' ' . Money::format((int)($l['repaidAmount'] ?? 0), $cur),
                    __('Loan account') => $account ? Money::format((int)($account['balance'] ?? 0), $cur) : '—',
                    __('Rules from') => $lendingFrom,
                ] as $label => $value)
                    @continue($value === null)
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ $label }}</label><div class="col-7"><span class="form-control-plaintext">{{ $value !== '' ? $value : '—' }}</span></div></div>
                @endforeach
                @php $fees = (array)($l['fees'] ?? []); $fmtPct = function ($v) { return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') . ' %'; }; @endphp
                @if ($fees)
                    @php $d = \App\Finance\LoanFees::disbursement((int)($l['amount'] ?? 0), $fees); @endphp
                    <div class="form-group row width-100"><label class="col-3 control-label">{{ __('Spideli fees on this loan') }}</label><div class="col-7"><span class="form-control-plaintext">
                        {{ __('Origination fee') }} {{ $fmtPct($fees['originationPercent'] ?? 0) }} ({{ Money::format($d['origination'], $cur) }})
                        · {{ __('Insurance premium') }} {{ $fmtPct($fees['insurancePremiumPercent'] ?? 0) }} ({{ Money::format($d['premium'], $cur) }}: {{ __('insurer') }} {{ Money::format($d['insurerShare'], $cur) }}, {{ __('Spideli') }} {{ Money::format($d['brokerage'], $cur) }}{{ !empty($fees['riskBand']) ? ', ' . __('risk') . ' ' . ucfirst($fees['riskBand']) : '' }})
                        · {{ __('Borrower receives') }} {{ Money::format($d['toBorrower'], $cur) }}<br>
                        {{ __('Commission on the lenders\' interest') }} {{ $fmtPct($fees['lenderCommissionPercent'] ?? 0) }}
                        · {{ __('Spideli\'s share of late fees') }} {{ $fmtPct($fees['lateFeePlatformSharePercent'] ?? 0) }}
                    </span></div></div>
                @else
                    <div class="form-group row width-100"><label class="col-3 control-label">{{ __('Spideli fees on this loan') }}</label><div class="col-7"><span class="form-control-plaintext">{{ __('none (created before the loan fees)') }}</span></div></div>
                @endif
                @if ($termsProblems && in_array($status, ['submitted', 'under_review', 'voting'], true))
                    <div class="form-group row width-100"><div class="col-7"><div class="alert alert-warning mb-0" id="loan_terms_problems">
                        <strong>{{ __('The borrower\'s terms are outside the region\'s limits:') }}</strong>
                        <ul class="mb-0">@foreach ($termsProblems as $tp)<li>{{ __($tp) }}</li>@endforeach</ul>
                        {{ __('The request cannot be approved or put to the vote as it is. Reject it, giving the reason, so the borrower can send it again.') }}
                    </div></div></div>
                @endif
                @if (!empty($l['description']))<div class="form-group row width-100"><label class="col-3 control-label">{{ __('Description') }}</label><div class="col-7"><span class="form-control-plaintext">{{ $l['description'] }}</span></div></div>@endif
                @if (!empty($l['reason']))<div class="form-group row width-100"><label class="col-3 control-label">{{ __('Reason') }}</label><div class="col-7"><span class="form-control-plaintext">{{ $l['reason'] }}</span></div></div>@endif
            </fieldset>

            @if (!empty($l['guarantor']['userId']))
            {{-- F15: the guarantor, and the note they signed --}}
            @php
                $g = (array)$l['guarantor'];
                $gStatus = (string)($g['status'] ?? 'invited');
                $gBadge = ['accepted' => 'finance-badge-ok', 'declined' => 'finance-badge-bad'][$gStatus] ?? 'finance-badge-warn';
                $gLabel = ['invited' => __('Invited, has not answered yet'), 'accepted' => __('Accepted and signed'), 'declined' => __('Declined')][$gStatus] ?? $gStatus;
            @endphp
            <fieldset>
                <legend><i class="mr-3 mdi mdi-account-check"></i>{{ __('Guarantor') }}</legend>
                @foreach ([
                    __('Guarantor') => $names[$g['userId']] ?? $g['userId'],
                    __('Answer') => null,
                    __('Invited') => $fmt($g['invitedAt'] ?? null),
                    __('Answered') => $fmt($g['respondedAt'] ?? null),
                ] as $label => $value)
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ $label }}</label><div class="col-7"><span class="form-control-plaintext">
                        @if ($value === null)<span class="{{ $gBadge }}">{{ $gLabel }}</span>@else{{ $value !== '' ? $value : '—' }}@endif
                    </span></div></div>
                @endforeach
                @if ($gStatus === 'accepted')
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ __('Signed by') }}</label><div class="col-7"><span class="form-control-plaintext">
                        {{ $g['signatureName'] ?? '—' }}
                        @if (!empty($g['signaturePath'])) · <a href="{{ route('finance.loans.guarantor_signature', $id) }}" target="_blank" rel="noopener">{{ __('View the signature') }}</a>@endif
                    </span></div></div>
                    <div class="form-group row width-100"><label class="col-3 control-label">{{ __('Note they signed') }}</label><div class="col-7">
                        @if (!empty($g['noteText']))
                            <div class="form-control-plaintext" style="white-space:pre-line;border-left:3px solid #ddd;padding-left:10px">{{ $g['noteText'] }}</div>
                        @else
                            <span class="form-control-plaintext text-muted">{{ __('No signed note: accepted before the note was introduced.') }}</span>
                        @endif
                    </div></div>
                @elseif ($gStatus === 'declined' && !empty($g['declineReason']))
                    <div class="form-group row width-100"><label class="col-3 control-label">{{ __('Reason') }}</label><div class="col-7"><span class="form-control-plaintext">{{ $g['declineReason'] }}</span></div></div>
                @endif
            </fieldset>
            @endif

            <fieldset>
                <legend><i class="mr-3 mdi mdi-chart-line"></i>{{ __('Credit assessment') }}</legend>
                <div class="form-group row width-100"><div class="col-7 finance-help">
                    {{ $assessment ? __('Saved assessment. The borrower sees it; when the vote opens, the group members see its score, band and factors (not the details).') : __('Not saved yet: the values below are the panel\'s suggestion from the borrower\'s history. Check and edit, then save.') }}
                </div></div>
                <form method="POST" action="{{ route('finance.loans.action', [$id, 'assessment']) }}">@csrf
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ __('Score (300 - 850)') }}</label><div class="col-7"><input type="number" min="300" max="850" name="score" class="form-control" value="{{ old('score', $a['score'] ?? '') }}" {{ $canManage ? '' : 'disabled' }}></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ __('Band') }}</label><div class="col-7">
                        <select name="band" class="form-control" {{ $canManage ? '' : 'disabled' }}>@foreach (['Excellent', 'Good', 'Fair', 'Poor'] as $b)<option {{ ($a['band'] ?? '') === $b ? 'selected' : '' }}>{{ $b }}</option>@endforeach</select></div></div>
                    <div class="form-group row width-100"><label class="col-3 control-label">{{ __('Factors the borrower sees') }}</label><div class="col-7">
                        <table class="table table-bordered table-sm mb-0">
                            <thead><tr><th>{{ __('Factor') }}</th><th style="width:130px">{{ __('Impact') }}</th><th>{{ __('Detail') }}</th></tr></thead>
                            <tbody>
                            @foreach (array_merge((array)($a['factors'] ?? []), [[], []]) as $i => $f)
                                <tr>
                                    <td><input type="text" name="factors[{{ $i }}][label]" class="form-control form-control-sm" value="{{ $f['label'] ?? '' }}" {{ $canManage ? '' : 'disabled' }}></td>
                                    <td><select name="factors[{{ $i }}][impact]" class="form-control form-control-sm" {{ $canManage ? '' : 'disabled' }}>
                                        <option value="positive" {{ ($f['impact'] ?? '') === 'positive' ? 'selected' : '' }}>{{ __('positive') }}</option>
                                        <option value="negative" {{ ($f['impact'] ?? '') === 'negative' ? 'selected' : '' }}>{{ __('negative') }}</option></select></td>
                                    <td><input type="text" name="factors[{{ $i }}][detail]" class="form-control form-control-sm" value="{{ $f['detail'] ?? '' }}" {{ $canManage ? '' : 'disabled' }}></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="finance-help">{{ __('Plain words: the borrower reads these. A row with no factor is ignored.') }}</div>
                    </div></div>
                    @if ($canManage)<div class="form-group row width-100"><div class="col-7"><button class="btn btn-primary">{{ __('Save the assessment') }}</button></div></div>@endif
                </form>
            </fieldset>

            {{-- F49: what the group members see of the borrower's credit assessment before voting --}}
            @if (!\App\Finance\Loans::isLoanCentre($l) && !empty($l['groupId']) && in_array($status, ['submitted', 'under_review', 'voting'], true))
            <fieldset>
                <legend><i class="mr-3 mdi mdi-account-group"></i>{{ $status === 'voting' ? __('What the group members see before voting') : __('What the group members will see before voting') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                @if ($voterView)
                    <p class="mb-1"><strong>{{ (int)$voterView['score'] }}</strong> / 850 · {{ __($voterView['band'] ?? '') }}
                        <span class="finance-help">({{ ($voterView['source'] ?? '') === 'review' ? __('the assessment saved above') : __('the borrower\'s credit score: no assessment saved') }})</span></p>
                    <ul class="mb-1">
                    @forelse ((array)($voterView['factors'] ?? []) as $vf)
                        <li><span class="{{ ($vf['impact'] ?? '') === 'negative' ? 'text-danger' : 'text-success' }}">{{ ($vf['impact'] ?? '') === 'negative' ? '−' : '+' }}</span> {{ $vf['label'] ?? '' }}</li>
                    @empty
                        <li class="text-muted">{{ __('No factor.') }}</li>
                    @endforelse
                    </ul>
                    <div class="finance-help">{{ __('Shown to the voters only while the vote is open, without the details. Saving a new assessment during the vote updates it.') }}</div>
                @else
                    <div class="alert alert-warning mb-0">{{ __('No credit assessment yet: save one above before opening the vote. The group members see it before they vote.') }}</div>
                @endif
                </div></div>
            </fieldset>
            @endif

            @if (in_array($status, ['voting', 'funding', 'agreement_pending', 'active', 'overdue', 'repaid', 'rejected'], true) && $eligible)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-vote"></i>{{ __('Group vote') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <p class="mb-1">{{ __('Votes cast') }}: <strong>{{ $cast }} / {{ $eligible }}</strong> · {{ __('approve') }} {{ $yes }} · {{ __('decline') }} {{ $no }}
                        · {{ __('needed') }}: {{ __('quorum') }} {{ $lending['voting']['quorumPercent'] ?? '—' }}%, {{ __('approval') }} {{ $lending['voting']['approvalPercent'] ?? '—' }}%</p>
                    <p class="mb-0">{{ __('Ends') }}: {{ $fmt($l['votingEndsAt'] ?? null) }} @if (!empty($l['votingClosedAt']))· {{ __('closed') }} {{ $fmt($l['votingClosedAt']) }}@endif
                        @if ($status === 'voting')· <strong>{{ $passes ? __('would pass now') : __('would not pass now') }}</strong>@endif</p>
                    <div class="finance-help">{{ __('Voters') }}: {{ implode(', ', array_map(function ($v) use ($names) { return $names[$v] ?? $v; }, (array)($l['eligibleVoterIds'] ?? []))) }}</div>
                </div></div>
            </fieldset>
            @endif

            @if ($canManage)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-gavel"></i>{{ __('Decision') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    @if ($status === 'submitted')
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'review']) }}" class="d-inline">@csrf<button class="btn btn-primary">{{ __('Start review') }}</button></form>
                    @elseif ($status === 'under_review' && \App\Finance\Loans::isLoanCentre($l))
                        {{-- F25: no group vote in the Loan Centre; the guarantor's consent and this review replace it --}}
                        @php $problem = \App\Finance\Loans::loanCentreProblem($l); @endphp
                        @if ($problem)
                            <div class="alert alert-warning mb-0">{{ __($problem) }} {{ __('It can be approved once the guarantor has accepted.') }}</div>
                        @else
                            <form method="POST" action="{{ route('finance.loans.action', [$id, 'approve-public']) }}" class="d-inline" onsubmit="return confirm('{{ __('Approve this loan? Every lender will see it in the Loan Centre.') }}')">@csrf
                                <button class="btn btn-success">{{ __('Approve and publish') }}</button>
                                <span class="finance-help ml-2">{{ __('in the Loan Centre, open to every lender. No group vote: the guarantor has accepted.') }}</span></form>
                        @endif
                    @elseif ($status === 'under_review')
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'open-vote']) }}" class="d-inline" onsubmit="return confirm('{{ __('Open the vote? The group members are notified.') }}')">@csrf
                            <button class="btn btn-success">{{ __('Open the vote') }}</button>
                            <span class="finance-help ml-2">{{ __('for') }} {{ $lending['voting']['durationHours'] ?? '?' }} {{ __('hours') }}</span></form>
                    @elseif ($status === 'voting' && $votingOver)
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'close-vote']) }}" class="d-inline">@csrf<button class="btn btn-primary">{{ __('Close the vote now') }}</button></form>
                    @endif

                    @if (in_array($status, ['submitted', 'under_review', 'voting'], true))
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'reject']) }}" class="mt-3" onsubmit="return confirm('{{ __('Reject this loan request?') }}')">@csrf
                            <input type="text" name="reason" class="form-control mb-1" placeholder="{{ __('Reason for the borrower') }}" required>
                            <button class="btn btn-outline-danger">{{ __('Reject') }}</button></form>
                    @endif

                    @if (in_array($status, ['funding', 'agreement_pending'], true))
                        <p class="mb-1">{{ $stuck ? __('This loan is stuck.') : __('Refund only if the loan cannot go on (the group did not fund it, or the borrower never accepted).') }}
                            {{ __('Refunding returns every lender\'s money from the loan account and cancels the loan.') }}</p>
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'refund']) }}" onsubmit="return confirm('{{ __('Refund every lender and cancel the loan?') }}')">@csrf
                            <input type="text" name="reason" class="form-control mb-1" placeholder="{{ __('Reason (the borrower and the lenders see it)') }}" required>
                            <button class="btn btn-danger">{{ __('Refund the lenders and cancel') }}</button></form>
                    @endif

                    @if (in_array($status, ['active', 'overdue', 'repaid'], true))
                        <p class="mb-1">{{ __('Owed to the lenders now') }}: <strong class="finance-amount">{{ Money::format($owedTotal, $cur) }}</strong> <span class="finance-help">{{ __('(lenders can also collect themselves in the app)') }}</span></p>
                        @if ($owedTotal > 0)
                            <form method="POST" action="{{ route('finance.loans.action', [$id, 'pay-lenders']) }}" class="d-inline" onsubmit="return confirm('{{ __('Pay every lender their share now?') }}')">@csrf<button class="btn btn-success">{{ __('Pay the lenders') }}</button></form>
                        @elseif ($status === 'repaid' && $account && (int)($account['balance'] ?? 0) > 0)
                            <form method="POST" action="{{ route('finance.loans.action', [$id, 'sweep']) }}" class="d-inline">@csrf<button class="btn btn-primary">{{ __('Move the rounding left') }} ({{ Money::format((int)$account['balance'], $cur) }}) {{ __('to the platform') }}</button></form>
                        @endif
                    @endif

                    @if (in_array($status, ['active', 'overdue'], true))
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'default']) }}" class="mt-3" onsubmit="return confirm('{{ __('Mark this loan defaulted? The borrower is restricted from loans.') }}')">@csrf
                            <input type="text" name="reason" class="form-control mb-1" placeholder="{{ __('After a documented review: why') }}" required>
                            <button class="btn btn-outline-danger">{{ __('Mark defaulted') }}</button></form>
                    @endif
                </div></div>
            </fieldset>
            @endif

            @if (!empty($l['guarantor']['userId']) && (($l['guarantor']['status'] ?? '') === 'accepted'))
            {{-- F35: the guarantor pays a late instalment --}}
            <fieldset id="loan_guarantor_pays">
                <legend><i class="mr-3 mdi mdi-shield-account"></i>{{ __('Paid by the guarantor') }}</legend>
                @php $gPaid = (int)($l['guarantorPaidAmount'] ?? 0); $gOwed = $gDebt ? max(0, (int)($gDebt['amount'] ?? 0) - (int)($gDebt['repaidAmount'] ?? 0)) : 0; @endphp
                @foreach ([
                    __('Taken from the guarantor') => Money::format($gPaid, $cur),
                    __('The borrower owes the guarantor') => Money::format($gOwed, $cur) . ($gDebt && $gOwed === 0 && $gPaid > 0 ? ' · ' . __('paid back') : ''),
                    __('Automatic charge') => $gAuto ? __('on, after') . ' ' . $gAfter . ' ' . __('day(s)') : __('off in this region'),
                    __('Due from the guarantor now') => Money::format($gDueNow, $cur),
                ] as $label => $value)
                    <div class="form-group row width-50"><label class="col-3 control-label">{{ $label }}</label><div class="col-7"><span class="form-control-plaintext finance-amount">{{ $value }}</span></div></div>
                @endforeach
                @if ($canManage && $gDueNow > 0)
                    <div class="form-group row width-100"><div class="col-7">
                        <form method="POST" action="{{ route('finance.loans.action', [$id, 'charge-guarantor']) }}" onsubmit="return confirm('{{ __('Take the late instalments from the guarantor\'s Finance wallet now?') }}')">@csrf
                            <button class="btn btn-warning">{{ __('Charge the guarantor now') }}</button>
                            <span class="finance-help ml-2">{{ __('Takes what is overdue, as much as their Finance wallet holds, as a repayment of this loan. The borrower then owes it to the guarantor, and both are told.') }}</span></form>
                    </div></div>
                @endif
            </fieldset>
            @endif

            @if ($fundings)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-account-cash"></i>{{ __('Lenders') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>{{ __('Lender') }}</th><th>{{ __('Lent') }}</th><th>{{ __('Collected') }}</th><th>{{ __('Spideli withheld') }}</th><th>{{ __('Owed now') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($fundings as $f)
                            @php $d = $f['data']; @endphp
                            <tr><td>{{ $names[$d['lenderId'] ?? ''] ?? '' }}</td><td class="finance-amount">{{ Money::format((int)($d['amount'] ?? 0), $cur) }}</td>
                                <td class="finance-amount">{{ Money::format((int)($d['collected'] ?? 0), $cur) }}</td>
                                <td class="finance-amount">{{ Money::format((int)($d['commissionWithheld'] ?? 0) + (int)($d['lateFeeWithheld'] ?? 0), $cur) }}</td>
                                <td class="finance-amount">{{ Money::format(max(0, (int)($owed[$f['id']] ?? 0)), $cur) }}</td><td>{{ $d['status'] ?? '' }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div></div>
            </fieldset>
            @endif

            @if ($schedule)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-calendar-clock"></i>{{ __('Repayment schedule') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>#</th><th>{{ __('Due') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Penalty') }}</th><th>{{ __('Due now') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @foreach ((array)($schedule['data']['installments'] ?? []) as $it)
                            <tr class="{{ ($it['status'] ?? '') === 'overdue' ? 'table-danger' : '' }}">
                                <td>{{ $it['number'] ?? '' }}</td><td>{{ $day($it['dueDate'] ?? null) }}</td>
                                <td class="finance-amount">{{ Money::format((int)($it['amount'] ?? 0), $cur) }}</td>
                                <td class="finance-amount">{{ Money::format((int)($it['penalty'] ?? 0), $cur) }}</td>
                                <td class="finance-amount">{{ Money::format((int)($it['amountDue'] ?? 0), $cur) }}</td>
                                <td class="finance-amount">{{ Money::format((int)($it['paidAmount'] ?? 0), $cur) }}</td>
                                <td>{{ $it['status'] ?? '' }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    <div class="finance-help mt-1">{{ __('Late penalty') }}: {{ $lending['latePenaltyPercent'] ?? 0 }}% {{ __('of what is unpaid, once per instalment, after') }} {{ config('finance.loan_grace_days', 3) }} {{ __('days of grace.') }}</div>
                </div></div>
            </fieldset>
            @endif

            @if ($repayments)
            <fieldset>
                <legend><i class="mr-3 mdi mdi-cash-refund"></i>{{ __('Repayments') }}</legend>
                <div class="form-group row width-100"><div class="col-7">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid by') }}</th><th>{{ __('Reference') }}</th></tr></thead>
                        <tbody>
                        @foreach ($repayments as $r)
                            <tr><td>{{ $fmt($r['data']['createdAt'] ?? null) }}</td><td class="finance-amount">{{ Money::format((int)($r['data']['amount'] ?? 0), $cur) }}</td>
                                <td>{{ ($r['data']['funding'] ?? '') === 'guarantor' ? __('the guarantor') : __('the borrower') }}</td>
                                <td class="finance-mono">@if (!empty($r['data']['txId']))<a href="{{ route('finance.ledger.show', $r['data']['txId']) }}">{{ $r['data']['reference'] ?? '' }}</a>@else{{ $r['data']['reference'] ?? '' }}@endif</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div></div>
            </fieldset>
            @endif

        </div></div>
        <div class="form-group col-12 text-center btm-btn">
            <a href="{{ route('finance.loans') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ __('Back') }}</a>
        </div>
        </div></div>
    </div>
</div>
@endsection
