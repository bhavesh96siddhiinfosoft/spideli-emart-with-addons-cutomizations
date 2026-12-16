@extends('layouts.app')
{{-- Commodities > Settings, per region (client's answer 7, C9): Spideli's default fee on a deal (fixed amount or % of the agreed
     amount, paid by the seller; the operator can change it on one item), and how many days a new item stays published. --}}
@section('content')
@php
    use App\Helpers\Commodities as C;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('com.settings.edit', $perms, true);
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_settings')])
    <div class="container-fluid">
        <form method="POST" action="{{ route('com.settings.save') }}" class="card border" id="com_settings_form">
            @csrf
            <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_settings') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.com_settings_help') }}</p></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead><tr><th>{{ trans('lang.com_region') }}</th><th>{{ trans('lang.com_fee_type') }}</th><th>{{ trans('lang.com_fee_value') }}</th><th>{{ trans('lang.com_validity_days') }}</th></tr></thead>
                        <tbody>
                        @forelse ($regions as $rid => $name)
                            @php $s = $values[$rid]; @endphp
                            <tr id="set_{{ $rid }}">
                                <td>{{ $name }}<div class="small text-muted">{{ $cur[$rid] ?? '' }}</div></td>
                                <td><select name="feeType[{{ $rid }}]" class="form-control" {{ $canEdit ? '' : 'disabled' }}>
                                    @foreach (C::FEE_TYPES as $t)<option value="{{ $t }}" {{ old("feeType.$rid", $s['feeType']) === $t ? 'selected' : '' }}>{{ trans('lang.com_fee_' . $t) }}{{ $t === 'fixed' && !empty($cur[$rid]) ? ' (' . $cur[$rid] . ')' : '' }}</option>@endforeach</select></td>
                                <td><input type="number" name="feeValue[{{ $rid }}]" class="form-control" min="0" step="0.01" value="{{ old("feeValue.$rid", $s['feeValue']) }}" {{ $canEdit ? '' : 'disabled' }}></td>
                                <td><input type="number" name="validityDays[{{ $rid }}]" class="form-control" min="1" max="365" step="1" value="{{ old("validityDays.$rid", $s['validityDays']) }}" {{ $canEdit ? '' : 'disabled' }}></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ trans('lang.com_no_regions') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($canEdit && $regions)
            <div class="form-group col-12 text-center btm-btn">
                <button type="submit" class="btn btn-primary" id="com_settings_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            </div>
            @endif
        </form>
    </div>
</div>
@endsection
