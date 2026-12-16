@extends('layouts.app')
{{-- Commodities > Items (the operator's screen, C8): every offer ("Available") and need ("Needs"), product or service, with its
     code, owner, status and interests; filters by status, section and kind. Open one to check it, see the interests, make a deal. --}}
@section('content')
@php
    use App\Helpers\Commodities as C;
    $q = function ($k, $v) use ($f) { return route('com.items', array_filter(array_merge($f, [$k => $v]), 'strlen')); };
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_items')])
    <div class="container-fluid">
        @include('carpool._frame_head', ['title' => trans('lang.com_items'), 'count' => count($rows), 'ri' => 'ri-store-3-fill', 'countId' => 'com_items_count'])
        <div class="table-list">
        <div class="card border">
            <div class="card-header d-flex justify-content-between align-items-start flex-wrap border-0" style="gap:10px">
                <div class="card-header-title">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_items') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.com_items_help') }}</p>
                </div>
                <form method="GET" action="{{ route('com.items') }}" class="form-inline card-header-right" id="com_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (C::STATUSES as $s)<option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.com_status_' . $s) }}</option>@endforeach
                    </select>
                    <select name="section" class="form-control mr-2 mb-2" onchange="this.form.submit()" aria-label="{{ trans('lang.com_section') }}">
                        <option value="">{{ trans('lang.com_section') }}: {{ trans('lang.all') }}</option>
                        @foreach (C::SECTIONS as $s)<option value="{{ $s }}" {{ $f['section'] === $s ? 'selected' : '' }}>{{ trans('lang.com_section_' . $s) }}</option>@endforeach
                    </select>
                    <select name="kind" class="form-control mb-2" onchange="this.form.submit()" aria-label="{{ trans('lang.com_kind') }}">
                        <option value="">{{ trans('lang.com_kind') }}: {{ trans('lang.all') }}</option>
                        @foreach (C::KINDS as $k)<option value="{{ $k }}" {{ $f['kind'] === $k ? 'selected' : '' }}>{{ trans('lang.com_kind_' . $k) }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive m-t-10">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_items" data-empty="{{ trans('lang.com_no_items') }}">
                        <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.com_code') }}</th><th>{{ trans('lang.com_title') }}</th><th>{{ trans('lang.com_section') }}</th>
                            <th>{{ trans('lang.com_quantity') }}</th><th>{{ trans('lang.com_owner') }}</th><th>{{ trans('lang.com_region') }}</th><th>{{ trans('lang.com_interests') }}</th><th>{{ trans('lang.com_posted') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $id => $r)
                            @php $st = C::state($r); @endphp
                            <tr id="item_{{ $id }}">
                                <td><span class="action-btn"><a href="{{ route('com.items.show', $id) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                <td><a href="{{ route('com.items.show', $id) }}" class="font-semibold">{{ $r['code'] ?? '' }}</a></td>
                                <td style="white-space:normal">{{ $r['title'] ?? '' }}@if (($r['kind'] ?? '') !== 'service' && !empty($r['productName']))<div class="small text-muted">{{ $r['productName'] }}</div>@endif</td>
                                <td>{{ trans('lang.com_section_' . (in_array($r['section'] ?? '', C::SECTIONS, true) ? $r['section'] : 'available')) }}<div class="small text-muted">{{ trans('lang.com_kind_' . (in_array($r['kind'] ?? '', C::KINDS, true) ? $r['kind'] : 'product')) }}</div></td>
                                <td>@if (is_numeric($r['quantity'] ?? null)){{ rtrim(rtrim(number_format((float)$r['quantity'], 2, '.', ''), '0'), '.') }} {{ $r['unit'] ?? '' }}@endif</td>
                                <td>{{ C::personName($users[$r['ownerId'] ?? ''] ?? null) }}</td>
                                <td>{{ $regions[$r['regionId'] ?? ''] ?? '' }}@if (!empty($r['city']))<div class="small text-muted">{{ $r['city'] }}</div>@endif</td>
                                <td>{{ (int)($r['interestCount'] ?? 0) }}</td>
                                <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ C::display($r['createdAt'] ?? null) }}</td>
                                <td><span class="badge {{ C::badge($st) }}">{{ trans('lang.com_status_' . $st) }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@endsection
