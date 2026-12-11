@extends('layouts.app')
@section('content')
{{-- F11 (client, 9-11 Dec 2026): the partners of the three kinds. The insurers (made here, as before) and the companies that
     signed up in the Store panel's Partner Panel (finance, insurance, project management), which the admin approves. --}}
@php
    use App\Finance\Partners;
    $e = $edit['data'] ?? [];
    $typeNames = ['insurance' => __('Insurance company'), 'finance' => __('Finance company'), 'project' => __('Project management company')];
    $statusNames = ['admin' => __('Made in the admin'), 'pending' => __('Waiting for approval'), 'approved' => __('Approved'), 'refused' => __('Refused'), 'off' => __('Switched off')];
    $statusBadges = ['admin' => 'badge-info', 'pending' => 'badge-warning', 'approved' => 'badge-success', 'refused' => 'badge-danger', 'off' => 'badge-secondary'];
    $selRegions = old('regionIds', $e['regionIds'] ?? []);
@endphp
<div class="page-wrapper finance-page">
    @include('finance._top', ['pageTitle' => __('Partners'), 'tab' => 'insurance'])
    <div class="container-fluid">
        <div class="mb-3">
            @if (in_array('finance.payments', json_decode(session('user_permissions') ?? '[]', true) ?: [], true))
                <a class="btn btn-outline-primary mr-2" href="{{ route('finance.partner_withdrawals') }}"><i class="mdi mdi-cash-multiple mr-1"></i>{{ __('Partner withdrawals') }}</a>
            @endif
            @if (($counts['pending'] ?? 0) > 0)
                <a class="btn btn-warning" href="{{ route('finance.insurance.partners', ['status' => 'pending']) }}" id="pt_pending_btn">{{ __(':n partner(s) waiting for approval', ['n' => $counts['pending']]) }}</a>
            @endif
        </div>
        @if ($canManage)
        <div class="card mb-4"><div class="card-body">
            <form method="POST" action="{{ route('finance.insurance.partners.save') }}" id="pt_form">
                @csrf
                <input type="hidden" name="id" value="{{ $edit['id'] ?? '' }}">
                <div class="row vendor_payout_create"><div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend><i class="mr-3 mdi mdi-domain"></i>{{ $edit ? __('Edit partner') : __('Add a partner') }}</legend>
                        <div class="form-group row width-100 mb-3"><div class="form-text text-muted">{{ __('The companies Spideli works with: insurers, finance companies and project management companies. Companies can also sign up themselves in the Partner Panel (Store panel) and wait for your approval; customers see the partner\'s name on its products.') }}</div></div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="pt-name">{{ __('Name') }}<span class="required-field"></span></label>
                            <div class="col-7"><input type="text" id="pt-name" name="name" class="form-control" value="{{ old('name', $e['name'] ?? '') }}" required></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="pt-type">{{ __('Kind of partner') }}<span class="required-field"></span></label>
                            <div class="col-7"><select id="pt-type" name="type" class="form-control">
                                @foreach ($typeNames as $k => $label)<option value="{{ $k }}" {{ old('type', Partners::type($e)) === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                            </select></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="pt-lic">{{ __('Licence number') }}</label>
                            <div class="col-7"><input type="text" id="pt-lic" name="licenceNumber" class="form-control" value="{{ old('licenceNumber', $e['licenceNumber'] ?? '') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="pt-country">{{ __('Country') }}</label>
                            <div class="col-7"><input type="text" id="pt-country" name="country" class="form-control" value="{{ old('country', $e['country'] ?? '') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="pt-contact">{{ __('Contact') }}</label>
                            <div class="col-7"><input type="text" id="pt-contact" name="contact" class="form-control" value="{{ old('contact', $e['contact'] ?? '') }}" placeholder="{{ __('Name, phone, e-mail') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="pt-commission">{{ __('Spideli commission (%)') }}</label>
                            <div class="col-7"><input type="text" id="pt-commission" name="commissionPercent" class="form-control" inputmode="decimal" value="{{ old('commissionPercent', isset($e['commissionPercent']) ? $e['commissionPercent'] : '') }}" placeholder="{{ __('Blank = the general percentage') }}"></div>
                        </div>
                        <div class="form-group row width-100 pt-regions-box">
                            <label class="col-2 control-label" for="pt-regions">{{ __('Regions') }}</label>
                            <div class="col-8"><select id="pt-regions" name="regionIds[]" class="form-control" multiple>
                                @foreach ($financeRegions as $rid => $rname)<option value="{{ $rid }}" {{ in_array($rid, (array)$selRegions, true) ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                            </select><div class="form-text text-muted">{{ __('The Finance regions where the partner works (several allowed).') }}</div></div>
                        </div>
                    </fieldset>
                </div></div>
                <div class="form-group col-12 text-center btm-btn">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Save') }}</button>
                    @if ($edit)<a href="{{ route('finance.insurance.partners') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>@endif
                </div>
            </form>
        </div></div>
        @endif
        <div class="card border mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('finance.insurance.partners') }}" class="form-inline mb-3" id="pt_filter">
                    <select name="type" class="form-control mr-2" aria-label="{{ __('Kind of partner') }}">
                        <option value="">{{ __('All kinds') }}</option>
                        @foreach ($typeNames as $k => $label)<option value="{{ $k }}" {{ $type === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                    </select>
                    <select name="status" class="form-control mr-2" aria-label="{{ __('Status') }}">
                        <option value="">{{ __('All statuses') }}</option>
                        @foreach ($statusNames as $k => $label)<option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $label }} ({{ $counts[$k] ?? 0 }})</option>@endforeach
                    </select>
                    <button type="submit" class="btn btn-outline-primary">{{ __('Filter') }}</button>
                </form>
                <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0" id="pt_table">
                    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Kind') }}</th><th>{{ __('Regions') }}</th><th>{{ __('Commission') }}</th><th>{{ __('Licence number') }}</th><th>{{ __('Contact') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        @php $d = $r['data']; $s = Partners::status($d); @endphp
                        <tr>
                            <td>{{ $d['name'] ?? '' }}@if (!empty($d['legalName']) && $d['legalName'] !== ($d['name'] ?? ''))<div class="small text-muted">{{ $d['legalName'] }}</div>@endif</td>
                            <td>{{ $typeNames[Partners::type($d)] }}</td>
                            <td>{{ implode(', ', array_map(function ($id) use ($regionNames) { return $regionNames[$id] ?? $id; }, (array)($d['regionIds'] ?? []))) }}</td>
                            <td>{{ isset($d['commissionPercent']) ? rtrim(rtrim(number_format((float)$d['commissionPercent'], 2, '.', ''), '0'), '.') . ' %' : __('General') }}</td>
                            <td>{{ $d['licenceNumber'] ?? '' }}</td>
                            <td>{{ ($d['contact'] ?? '') !== '' ? $d['contact'] : trim(($d['email'] ?? '') . ' ' . trim(($d['phone']['countryCode'] ?? '') . ' ' . ($d['phone']['phoneNumber'] ?? ''))) }}</td>
                            <td><span class="badge {{ $statusBadges[$s] }}">{{ $statusNames[$s] }}</span></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-primary" href="{{ route('finance.insurance.partners.show', $r['id']) }}">{{ __('Open') }}</a>
                                @if ($canManage)<a class="btn btn-sm btn-outline-primary" href="{{ route('finance.insurance.partners', ['edit' => $r['id']]) }}">{{ __('Edit') }}</a>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted">{{ $total ? __('No partner matches these filters.') : __('No partner yet. Add one before creating products.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    $(function () {
        if ($.fn.select2) {
            $('#pt-regions').select2({ width: '100%', placeholder: {!! json_encode(__('Choose the regions')) !!} });
        }
    });
</script>
@endsection
