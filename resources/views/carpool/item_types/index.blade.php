@extends('layouts.app')
{{-- Carpool > Parcel item types (user, 10 Dec): the kinds of item travellers carry, with icon, unit, active and the price
     allowed per unit in each region of the Carpool section(s). --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $unitText = function ($t) { return $t['unit'] === 'bag' ? trans('lang.cp_unit_bag') . ' (' . rtrim(rtrim(number_format((float)$t['bagKg'], 1, '.', ''), '0'), '.') . ' kg)' : trans('lang.cp_unit_' . $t['unit']); };
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_item_types')])
    <div class="container-fluid">
        <div class="card border">
            {{-- the same header as the other list pages (Parcel Categories...) --}}
            <div class="card-header d-flex justify-content-between align-items-center border-0">
                <div class="card-header-title">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_item_types') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.cp_item_types_help') }}</p>
                </div>
                <div class="card-header-right d-flex align-items-center">
                    @if (!$types)
                        <div class="card-header-btn mr-3">
                            <form method="POST" action="{{ route('cp.items.copy') }}" id="cp_items_copy">@csrf
                                <button type="submit" class="btn-primary btn rounded-full">{{ trans('lang.cp_item_copy') }}</button></form>
                        </div>
                    @endif
                    <div class="card-header-btn mr-3">
                        <a class="btn-primary btn rounded-full" href="{{ route('cp.items.create') }}" id="cp_items_add"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.cp_item_add') }}</a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="cp_items">
                        <thead><tr><th>{{ trans('lang.cp_item_icon') }}</th><th>{{ trans('lang.cp_item_name') }}</th><th>{{ trans('lang.cp_parcel_unit') }}</th>
                            <th>{{ trans('lang.cp_parcel_price_limits') }}</th><th>{{ trans('lang.cp_item_order') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.actions') }}</th></tr></thead>
                        <tbody>
                        @forelse ($types as $id => $t)
                            <tr id="item_{{ $id }}">
                                <td class="text-center" style="width:60px"><i class="fa {{ $t['icon'] }}" style="font-size:22px;color:#ff683a"></i></td>
                                <td><a href="{{ route('cp.items.edit', $id) }}">{{ $t['title'] }}</a></td>
                                <td>{{ $unitText($t) }}@if ($t['unit'] === 'kg')<div class="small text-muted">{{ trans('lang.cp_item_max_short', ['kg' => rtrim(rtrim(number_format((float)$t['maxWeightKg'], 1, '.', ''), '0'), '.')]) }}</div>@endif</td>
                                <td class="small">
                                    @php $shown = 0; @endphp
                                    @foreach ($regions as $rid => $rg)
                                        @if (isset($t['priceLimits'][$rid]))
                                            @php $l = $t['priceLimits'][$rid]; $shown++; @endphp
                                            <div>{{ $rg['name'] ?? $rid }}: {{ $l['min'] !== null ? Carpool::amount($l['min'], $rg['currency'] ?? '') : '–' }} → {{ $l['max'] !== null ? Carpool::amount($l['max'], $rg['currency'] ?? '') : '–' }}</div>
                                        @endif
                                    @endforeach
                                    @if (!$shown)<span class="text-muted">{{ trans('lang.cp_item_no_limit') }}</span>@endif
                                </td>
                                <td>{{ $t['order'] }}</td>
                                <td>@if ($t['publish'])<span class="badge badge-success">{{ trans('lang.cp_item_active') }}</span>@else<span class="badge badge-secondary">{{ trans('lang.cp_item_inactive') }}</span>@endif</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('cp.items.edit', $id) }}" class="btn btn-sm btn-outline-primary" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                    <form method="POST" action="{{ route('cp.items.toggle', $id) }}" class="d-inline">@csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $t['publish'] ? trans('lang.cp_item_deactivate') : trans('lang.cp_item_activate') }}</button></form>
                                    <form method="POST" action="{{ route('cp.items.delete', $id) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.cp_item_delete_confirm')) }})">@csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">{{ trans('lang.cp_item_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
