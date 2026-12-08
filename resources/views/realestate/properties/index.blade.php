@extends('layouts.app')
{{-- Real Estate > Properties: every listing, those waiting for review first, with the filters status / purpose / type --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $q = function ($k, $v) use ($f) { return route('re.properties', array_filter(array_merge($f, [$k => $v]), 'strlen')); };
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_property_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'building-four.png', 'title' => trans('lang.re_property_plural'), 'count' => $total, 'stats' => [
            ['<a href="' . e($q('status', '')) . '">' . e($total) . '</a>', trans('lang.re_property_total'), 'events/ev_total.png', 'bg--1'],
            ['<a href="' . e($q('status', 'pending')) . '">' . e($counts['pending']) . '</a>', trans('lang.re_properties_to_review'), 'events/ev_on_sale.png', 'bg--5'],
            ['<a href="' . e($q('status', 'published')) . '">' . e($counts['published']) . '</a>', trans('lang.re_status_published'), 'events/cat_active.png', 'bg--6'],
            ['<a href="' . e($q('status', 'refused')) . '">' . e($counts['refused']) . '</a>', trans('lang.re_status_refused'), 'events/item_off.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_property_list') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.re_property_help') }}</p>
                    <form method="GET" action="{{ route('re.properties') }}" class="form-inline mt-3">
                        <select name="status" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (RealEstate::PROPERTY_STATUSES as $s)
                                <option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.re_status_' . $s) }} ({{ $counts[$s] ?? 0 }})</option>
                            @endforeach
                        </select>
                        <select name="purpose" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.re_purpose') }}: {{ trans('lang.all') }}</option>
                            @foreach (RealEstate::PURPOSES as $s)
                                <option value="{{ $s }}" {{ $f['purpose'] === $s ? 'selected' : '' }}>{{ trans('lang.re_purpose_' . $s) }}</option>
                            @endforeach
                        </select>
                        <select name="type" class="form-control mr-2 mb-2">
                            <option value="">{{ trans('lang.re_type') }}: {{ trans('lang.all') }}</option>
                            @foreach ($types as $t)
                                <option value="{{ $t['id'] }}" {{ $f['type'] === $t['id'] ? 'selected' : '' }}>{{ RealEstate::typeName($t) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary mb-2">{{ trans('lang.re_filter') }}</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table id="rePropertyTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.re_no_properties') }}">
                            <thead>
                                <tr>
                                    <th class="no-sort">{{ trans('lang.actions') }}</th>
                                    <th>{{ trans('lang.re_property') }}</th>
                                    <th>{{ trans('lang.re_type') }}</th>
                                    <th>{{ trans('lang.re_price') }}</th>
                                    <th>{{ trans('lang.re_listed_by') }}</th>
                                    <th>{{ trans('lang.status') }}</th>
                                    <th>{{ trans('lang.re_featured') }}</th>
                                    <th>{{ trans('lang.re_updated') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($rows as $p)
                                @php
                                    $st = $p['status'] ?? 'draft';
                                    $cur = $p['currency'] ?? '';
                                    $photo = is_array($p['photos'] ?? null) && $p['photos'] ? (string)reset($p['photos']) : '';
                                    $ag = $agencies[$p['agencyId'] ?? ''] ?? null;
                                    $ow = $owners[$p['ownerId'] ?? ''] ?? null;
                                @endphp
                                <tr>
                                    <td><span class="action-btn"><a href="{{ route('re.properties.show', $p['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a></span></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if ($photo !== '')<img src="{{ $photo }}" alt="" class="mr-2 re-thumb">@endif
                                            <div><a href="{{ route('re.properties.show', $p['id']) }}" class="font-semibold">{{ $p['title'] ?? $p['id'] }}</a>
                                                <div class="text-muted small">{{ trim(($p['district'] ?? '') . (!empty($p['district']) && !empty($p['city']) ? ', ' : '') . ($p['city'] ?? '')) }}</div></div>
                                        </div>
                                    </td>
                                    <td>{{ RealEstate::typeName($types[$p['typeId'] ?? ''] ?? null) }}<div class="text-muted small">{{ in_array($p['purpose'] ?? '', RealEstate::PURPOSES, true) ? trans('lang.re_purpose_' . $p['purpose']) : '' }}</div></td>
                                    <td>
                                        @if (in_array($p['purpose'] ?? '', ['rent', 'both'], true) && isset($p['rent']['amount']))<div>{{ RealEstate::amount($p['rent']['amount'], $cur) }} {{ trans('lang.re_per_month') }}</div>@endif
                                        @if (in_array($p['purpose'] ?? '', ['sale', 'both'], true))<div>{{ !empty($p['sale']['onRequest']) ? trans('lang.re_price_on_request') : RealEstate::amount($p['sale']['price'] ?? null, $cur) }}</div>@endif
                                    </td>
                                    <td>
                                        @if ($ag)<i class="mdi mdi-domain"></i> {{ $ag['name'] ?? '' }}@endif
                                        @if ($ow)<div><i class="mdi mdi-account"></i> {{ RealEstate::personName($ow) }}</div>@endif
                                    </td>
                                    <td data-order="{{ $st === 'pending' ? 0 : 1 }}"><span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_status_' . $st) }}</span></td>
                                    <td data-order="{{ !empty($p['featured']) ? 1 : 0 }}">@if (in_array('re.properties.edit', $rePerms) && $st === 'published')<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('re.properties.toggle', $p['id']) }}" data-field="featured" {{ !empty($p['featured']) ? 'checked' : '' }}><span class="slider round"></span></label>@else{{ !empty($p['featured']) ? trans('lang.yes') : '' }}@endif</td>
                                    <td data-order="{{ ($p['updatedAt'] ?? null) instanceof DateTimeInterface ? $p['updatedAt']->getTimestamp() : 0 }}">{{ RealEstate::display($p['updatedAt'] ?? null) }}</td>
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
@include('events._list_js')
@endsection
