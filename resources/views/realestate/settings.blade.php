@extends('layouts.app')
{{-- Real Estate > Settings, per region (re_settings/{regionId}): review of new properties, photos, unanswered requests,
     the days an agency has to answer a paid estimate, the documents asked from agencies, the kinds of proof of ownership.
     The admin commission is on the Real Estate section (global) and on each agency (its own). --}}
@section('content')
@php
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.settings.edit', $rePerms);
    $agencyDocs = old('agencyDocuments', $s['agencyDocuments']);
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_settings')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-body">
                <form method="GET" action="{{ route('re.settings') }}" class="form-inline">
                    <label class="mr-2" for="rs_region">{{ trans('lang.re_region') }}</label>
                    <select id="rs_region" name="region" class="form-control mr-2" onchange="this.form.submit()">
                        @foreach ($regions as $id => $r)
                            <option value="{{ $id }}" {{ $regionId === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @if (!$s['saved'] && $regionId !== '')<span class="text-muted">{{ trans('lang.re_settings_defaults') }}</span>@endif
                </form>
            </div>
        </div>
        @if ($regionId !== '')
        <form method="POST" action="{{ route('re.settings.save') }}" id="reSettingsForm">
            @csrf
            <input type="hidden" name="regionId" value="{{ $regionId }}">
            <div class="card border">
                <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_settings_listings') }}</h3></div>
                <div class="card-body">
                    <div class="form-check mb-3">
                        <input type="checkbox" id="rs_review" name="reviewProperties" value="1" {{ old('_token') ? (old('reviewProperties') ? 'checked' : '') : ($s['reviewProperties'] ? 'checked' : '') }} {{ $canEdit ? '' : 'disabled' }}>
                        <label for="rs_review">{{ trans('lang.re_settings_review') }}</label>
                        <div class="text-muted small">{{ trans('lang.re_settings_review_help') }}</div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="rs_photos">{{ trans('lang.re_settings_max_photos') }}</label>
                            <input type="number" class="form-control" id="rs_photos" name="maxPhotos" min="1" max="50" required value="{{ old('maxPhotos', $s['maxPhotos']) }}" {{ $canEdit ? '' : 'disabled' }}>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rs_overdue">{{ trans('lang.re_settings_overdue') }}</label>
                            <input type="number" class="form-control" id="rs_overdue" name="requestOverdueDays" min="1" max="60" required value="{{ old('requestOverdueDays', $s['requestOverdueDays']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_overdue_help') }}</div>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rs_estimate_days">{{ trans('lang.re_settings_estimate_days') }}</label>
                            <input type="number" class="form-control" id="rs_estimate_days" name="estimateAnswerDays" min="1" max="60" required value="{{ old('estimateAnswerDays', $s['estimateAnswerDays']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_estimate_days_help') }}</div>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rs_min_withdrawal">{{ trans('lang.re_settings_min_withdrawal') }}</label>
                            <input type="number" class="form-control" id="rs_min_withdrawal" name="minWithdrawal" min="0" step="any" value="{{ old('minWithdrawal', $s['minWithdrawal'] ?? '') }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_min_withdrawal_help') }}</div>
                        </div>
                        {{-- RE4 (client, 10 Dec): the admin sets the notice period --}}
                        <div class="col-md-4 form-group">
                            <label for="rs_notice_days">{{ trans('lang.re_settings_notice_days') }}</label>
                            <input type="number" class="form-control" id="rs_notice_days" name="mandateNoticeDays" min="0" max="365" required value="{{ old('mandateNoticeDays', $s['mandateNoticeDays']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_notice_days_help') }}</div>
                        </div>
                        {{-- RE5 (client, 10 Dec, D12): the tenant's rent reminder and the late notice --}}
                        <div class="col-md-4 form-group">
                            <label for="rs_rent_reminder">{{ trans('lang.re_settings_rent_reminder') }}</label>
                            <input type="number" class="form-control" id="rs_rent_reminder" name="rentReminderDays" min="0" max="30" required value="{{ old('rentReminderDays', $s['rentReminderDays']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_rent_reminder_help') }}</div>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rs_rent_late">{{ trans('lang.re_settings_rent_late') }}</label>
                            <input type="number" class="form-control" id="rs_rent_late" name="rentLateDays" min="1" max="60" required value="{{ old('rentLateDays', $s['rentLateDays']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_rent_late_help') }}</div>
                        </div>
                        {{-- RE5 repairs (R11): tenants' reports left open too long show in red --}}
                        <div class="col-md-4 form-group">
                            <label for="rs_ticket_overdue">{{ trans('lang.re_settings_ticket_overdue') }}</label>
                            <input type="number" class="form-control" id="rs_ticket_overdue" name="ticketOverdueDays" min="1" max="60" required value="{{ old('ticketOverdueDays', $s['ticketOverdueDays']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_ticket_overdue_help') }}</div>
                        </div>
                        {{-- F100 (V3): Spideli's commission on the visit fees agencies and owners set on their properties --}}
                        <div class="col-md-4 form-group">
                            <label for="rs_visit_fee_commission">{{ trans('lang.re_settings_visit_fee_commission') }}</label>
                            <input type="number" class="form-control" id="rs_visit_fee_commission" name="visitFeeCommissionPercent" min="0" max="100" step="0.01" required value="{{ old('visitFeeCommissionPercent', $s['visitFeeCommissionPercent']) }}" {{ $canEdit ? '' : 'disabled' }}>
                            <div class="text-muted small">{{ trans('lang.re_settings_visit_fee_commission_help') }}</div>
                        </div>
                    </div>
                    <div class="alert alert-info mb-0 small" id="rs_commission_note">{{ trans('lang.re_settings_commission_note') }}</div>
                </div>
            </div>
            @foreach ([['agencyDocuments', $agencyDocs, 're_settings_agency_docs']] as [$field, $rows, $label])
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.' . $label) }}</h3><p class="mb-0 text-muted">{{ trans('lang.re_settings_docs_help') }}</p></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-2 re-doc-rows" data-field="{{ $field }}">
                            <thead><tr><th>{{ trans('lang.re_document') }}</th><th style="width:140px">{{ trans('lang.re_required') }}</th>@if ($canEdit)<th style="width:60px"></th>@endif</tr></thead>
                            <tbody>
                            @foreach (array_values((array)$rows) as $i => $d)
                                <tr>
                                    <td><input type="hidden" name="{{ $field }}[{{ $i }}][key]" value="{{ $d['key'] ?? '' }}"><input type="text" class="form-control" name="{{ $field }}[{{ $i }}][name]" maxlength="80" value="{{ $d['name'] ?? '' }}" {{ $canEdit ? '' : 'disabled' }}></td>
                                    <td><input type="checkbox" id="{{ $field }}_req_{{ $i }}" name="{{ $field }}[{{ $i }}][required]" value="1" {{ !empty($d['required']) ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}><label for="{{ $field }}_req_{{ $i }}">{{ trans('lang.re_required') }}</label></td>
                                    @if ($canEdit)<td><a href="javascript:void(0)" class="re-row-remove text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a></td>@endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @if ($canEdit)<button type="button" class="btn btn-sm btn-outline-primary re-row-add" data-field="{{ $field }}"><i class="mdi mdi-plus"></i> {{ trans('lang.re_add_document') }}</button>@endif
                    </div>
                </div>
            @endforeach
            <div class="card border">
                <div class="card-header"><h3 class="text-dark-2 mb-1 h4">{{ trans('lang.re_settings_proofs') }}</h3><p class="mb-0 text-muted">{{ trans('lang.re_settings_proofs_help') }}</p></div>
                <div class="card-body">
                    <textarea class="form-control" name="ownershipProofs" rows="4" maxlength="2000" {{ $canEdit ? '' : 'disabled' }}>{{ old('ownershipProofs', implode("\n", $s['ownershipProofs'])) }}</textarea>
                </div>
            </div>
            @if ($canEdit)
            <div class="form-group col-12 text-center btm-btn">
                <button type="submit" class="btn btn-primary save-form-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            </div>
            @endif
        </form>
        @endif
    </div>
</div>
@endsection
@section('scripts')
<script type="text/javascript">
    $(function () {
        $(document).on('click', '.re-row-add', function () {
            var field = $(this).data('field');
            var $body = $('table.re-doc-rows[data-field="' + field + '"] tbody');
            var i = Date.now();
            $body.append('<tr><td><input type="hidden" name="' + field + '[' + i + '][key]" value=""><input type="text" class="form-control" name="' + field + '[' + i + '][name]" maxlength="80"></td>'
                + '<td><input type="checkbox" id="' + field + '_req_' + i + '" name="' + field + '[' + i + '][required]" value="1" checked><label for="' + field + '_req_' + i + '">' + {!! json_encode(trans('lang.re_required')) !!} + '</label></td>'
                + '<td><a href="javascript:void(0)" class="re-row-remove text-danger"><i class="mdi mdi-delete"></i></a></td></tr>');
            $body.find('tr:last input[type=text]').focus();
        });
        $(document).on('click', '.re-row-remove', function () {
            $(this).closest('tr').remove();
        });
    });
</script>
@endsection
