@extends('layouts.app')
{{-- Travel > Transport companies (T1), laid out like the Real Estate agencies: to check, approved, refused; the Active switch
     suspends a company (its departures stop being made and sold). --}}
@section('content')
@php
    use App\Helpers\Travel;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.tr_company_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'store.png', 'title' => trans('lang.tr_company_plural'), 'count' => $total, 'stats' => [
            ['<a href="' . e(route('tr.companies')) . '">' . e($total) . '</a>', trans('lang.tr_company_total'), 'events/org_total.png', 'bg--1'],
            ['<a href="' . e(route('tr.companies', ['status' => 'pending'])) . '">' . e($counts['pending']) . '</a>', trans('lang.tr_review_pending'), 'events/org_to_pay.png', 'bg--5'],
            ['<a href="' . e(route('tr.companies', ['status' => 'approved'])) . '">' . e($counts['approved']) . '</a>', trans('lang.tr_review_approved'), 'events/org_active.png', 'bg--6'],
            ['<a href="' . e(route('tr.companies', ['status' => 'refused'])) . '">' . e($counts['refused']) . '</a>', trans('lang.tr_review_refused'), 'events/org_off.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-0">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.tr_company_list') }}@if ($status) <span class="badge {{ Travel::badge($status) }}">{{ trans('lang.tr_review_' . $status) }}</span>@endif</h3>
                        <p class="mb-0 text-dark-2">{{ trans('lang.tr_company_help') }}</p>
                    </div>
                    <div class="card-header-right d-flex align-items-center">
                        @if (in_array('tr.companies.create', $perms))
                            <div class="card-header-btn mr-3"><a class="btn-primary btn rounded-full" href="{{ route('tr.companies.create') }}" id="tr_company_add"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.tr_company_create') }}</a></div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table id="trCompanyTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.tr_company_none') }}">
                            <thead><tr>
                                <th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.tr_company') }}</th><th>{{ trans('lang.tr_contact') }}</th><th>{{ trans('lang.tr_region') }}</th>
                                <th>{{ trans('lang.tr_verification') }}</th><th>{{ trans('lang.tr_documents') }}</th><th>{{ trans('lang.tr_route_plural') }}</th><th>{{ trans('lang.tr_booking_plural') }}</th><th>{{ trans('lang.active') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($rows as $r)
                                @php $vs = Travel::verification($r); $on = ($r['isActive'] ?? true) !== false; @endphp
                                <tr id="company_{{ $r['id'] }}">
                                    <td><span class="action-btn">
                                        <a href="{{ route('tr.companies.show', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>
                                        @if (in_array('tr.companies.edit', $perms))<a href="{{ route('tr.companies.edit', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>@endif
                                        {{-- the company's documents on the shared review page (Document Management, user 22 Dec) --}}
                                        @if (!empty($r['authorId']) && in_array('documents.list', $perms))<a href="{{ route('documents.review', ['travel', $r['authorId']]) }}" class="tr-verify-docs" data-toggle="tooltip" title="{{ trans('lang.tr_verify_documents') }}"><i class="mdi mdi-file-check"></i></a>@endif
                                    </span></td>
                                    <td><div class="d-flex align-items-center">
                                        @if (!empty($r['logo']))<img src="{{ $r['logo'] }}" alt="" class="mr-2 tr-thumb">@else<span class="mr-2 tr-thumb d-inline-flex align-items-center justify-content-center bg-light"><i class="mdi mdi-bus"></i></span>@endif
                                        <div><a href="{{ route('tr.companies.show', $r['id']) }}" class="font-semibold">{{ $r['name'] ?? '' }}</a>
                                            @if (!empty($r['isDocumentVerify']))<i class="mdi mdi-check-decagram" style="color:#0FBF00" title="{{ trans('lang.tr_verified') }}"></i>@endif
                                            <div class="text-muted small">{{ $r['city'] ?? '' }}</div></div>
                                    </div></td>
                                    <td>{{ $r['email'] ?? '' }}<div class="text-muted small">{{ App\Helpers\RealEstate::phone($r['phone'] ?? '') }}</div></td>
                                    <td>{{ $regions[$r['regionId'] ?? '']['name'] ?? ($r['regionId'] ?? '') }}</td>
                                    <td data-order="{{ $vs }}"><span class="badge {{ Travel::badge($vs) }}">{{ trans('lang.tr_review_' . $vs) }}</span></td>
                                    @php $ds = $docs[$r['id']] ?? null; @endphp
                                    <td data-order="{{ $ds ? $ds['approved'] : 0 }}">@if ($ds && $ds['asked'])<span class="badge {{ $ds['complete'] ? 'badge-success' : ($ds['pending'] ? 'badge-warning' : 'badge-light') }}">{{ trans('lang.tr_docs_count', ['approved' => $ds['approved'], 'asked' => $ds['asked']]) }}</span>@if ($ds['pending'])<div class="small text-warning">{{ trans('lang.tr_docs_to_check', ['n' => $ds['pending']]) }}</div>@endif @else<span class="text-muted small">-</span>@endif</td>
                                    <td>{{ $routes[$r['id']] ?? 0 }}</td>
                                    <td>{{ $bookings[$r['id']] ?? 0 }}</td>
                                    <td data-order="{{ $on ? 1 : 0 }}">@if (in_array('tr.companies.edit', $perms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('tr.companies.toggle', $r['id']) }}" data-field="isActive" {{ $on ? 'checked' : '' }}><span class="slider round"></span></label>@else<span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.yes') : trans('lang.no') }}</span>@endif</td>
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
