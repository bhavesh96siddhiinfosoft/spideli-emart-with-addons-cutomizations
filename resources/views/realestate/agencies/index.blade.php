@extends('layouts.app')
{{-- Real Estate > Agencies (RE1, RE4), laid out like the Stores list --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_agency_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'store.png', 'title' => trans('lang.re_agency_plural'), 'count' => $total, 'stats' => [
            ['<a href="' . e(route('re.agencies')) . '">' . e($total) . '</a>', trans('lang.re_agency_total'), 'events/org_total.png', 'bg--1'],
            ['<a href="' . e(route('re.agencies', ['status' => 'pending'])) . '">' . e($counts['pending']) . '</a>', trans('lang.re_review_pending'), 'events/org_to_pay.png', 'bg--5'],
            ['<a href="' . e(route('re.agencies', ['status' => 'approved'])) . '">' . e($counts['approved']) . '</a>', trans('lang.re_review_approved'), 'events/org_active.png', 'bg--6'],
            ['<a href="' . e(route('re.agencies', ['status' => 'refused'])) . '">' . e($counts['refused']) . '</a>', trans('lang.re_review_refused'), 'events/org_off.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-0">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_agency_list') }}@if ($status) <span class="badge {{ RealEstate::badge($status) }}">{{ trans('lang.re_review_' . $status) }}</span>@endif</h3>
                        <p class="mb-0 text-dark-2">{{ trans('lang.re_agency_help') }}</p>
                    </div>
                    <div class="card-header-right d-flex align-items-center">
                        @if (in_array('re.agencies.create', $rePerms))
                            <div class="card-header-btn mr-3">
                                <a class="btn-primary btn rounded-full" href="{{ route('re.agencies.create') }}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.re_agency_create') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table id="reAgencyTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.re_agency_none') }}">
                            <thead>
                                <tr>
                                    <th class="no-sort">{{ trans('lang.actions') }}</th>
                                    <th>{{ trans('lang.re_agency') }}</th>
                                    <th>{{ trans('lang.re_contact') }}</th>
                                    <th>{{ trans('lang.re_region') }}</th>
                                    <th>{{ trans('lang.re_verification') }}</th>
                                    <th>{{ trans('lang.re_property_plural') }}</th>
                                    <th>{{ trans('lang.active') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($rows as $r)
                                @php
                                    $vs = $r['verification']['status'] ?? 'pending';
                                    $on = ($r['isActive'] ?? true) !== false;
                                @endphp
                                <tr>
                                    <td>
                                        <span class="action-btn">
                                            <a href="{{ route('re.agencies.show', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>
                                            @if (in_array('re.agencies.edit', $rePerms))
                                                <a href="{{ route('re.agencies.edit', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if (!empty($r['logo']))<img src="{{ $r['logo'] }}" alt="" class="mr-2 re-thumb">@else<span class="mr-2 re-thumb d-inline-flex align-items-center justify-content-center bg-light"><i class="mdi mdi-domain"></i></span>@endif
                                            <div>
                                                <a href="{{ route('re.agencies.show', $r['id']) }}" class="font-semibold">{{ $r['name'] ?? '' }}</a>
                                                @if (!empty($r['isDocumentVerify']))<i class="mdi mdi-check-decagram" style="color:#0FBF00" title="{{ trans('lang.re_verified') }}"></i>@endif
                                                <div class="text-muted small">{{ $r['city'] ?? '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $r['email'] ?? '' }}<div class="text-muted small">{{ RealEstate::phone($r['phone'] ?? '') }}</div></td>
                                    <td>{{ $regions[$r['regionId'] ?? '']['name'] ?? ($r['regionId'] ?? '') }}</td>
                                    <td data-order="{{ $vs }}"><span class="badge {{ RealEstate::badge($vs) }}">{{ trans('lang.re_review_' . $vs) }}</span></td>
                                    <td>{{ $props[$r['id']] ?? 0 }}</td>
                                    <td data-order="{{ $on ? 1 : 0 }}">@if (in_array('re.agencies.edit', $rePerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('re.agencies.toggle', $r['id']) }}" data-field="isActive" {{ $on ? 'checked' : '' }}><span class="slider round"></span></label>@else<span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.yes') : trans('lang.no') }}</span>@endif</td>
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
