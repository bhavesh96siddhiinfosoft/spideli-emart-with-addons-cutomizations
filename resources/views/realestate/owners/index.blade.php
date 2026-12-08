@extends('layouts.app')
{{-- Real Estate > Property owners (RE1, RE8): customers who asked to list properties, approved once by the admin --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $listTitle = ['approved' => trans('lang.approved_owners'), 'pending' => trans('lang.approval_pending_owners'), 'refused' => trans('lang.re_review_refused')][$status] ?? trans('lang.all_owners');
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => $listTitle])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'users.png', 'title' => trans('lang.re_owner_plural'), 'count' => $total, 'stats' => [
            ['<a href="' . e(route('re.owners')) . '">' . e($total) . '</a>', trans('lang.re_owner_total'), 'events/org_total.png', 'bg--1'],
            ['<a href="' . e(route('re.owners', ['status' => 'pending'])) . '">' . e($counts['pending']) . '</a>', trans('lang.re_review_pending'), 'events/org_to_pay.png', 'bg--5'],
            ['<a href="' . e(route('re.owners', ['status' => 'approved'])) . '">' . e($counts['approved']) . '</a>', trans('lang.re_review_approved'), 'events/org_active.png', 'bg--6'],
            ['<a href="' . e(route('re.owners', ['status' => 'refused'])) . '">' . e($counts['refused']) . '</a>', trans('lang.re_review_refused'), 'events/org_off.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-0">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-2 h4">{{ $listTitle }}</h3>
                        <p class="mb-0 text-dark-2">{{ trans('lang.re_owner_help') }}</p>
                    </div>
                    <div class="card-header-right d-flex align-items-center">
                        @if (in_array('re.owners.create', $rePerms))
                            <div class="card-header-btn mr-3">
                                <a class="btn-primary btn rounded-full" href="{{ route('re.owners.create') }}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.re_owner_create') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table id="reOwnerTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.re_owner_none') }}">
                            <thead>
                                <tr>
                                    <th class="no-sort">{{ trans('lang.actions') }}</th>
                                    <th>{{ trans('lang.re_name') }}</th>
                                    <th>{{ trans('lang.re_contact') }}</th>
                                    <th>{{ trans('lang.re_region') }}</th>
                                    <th>{{ trans('lang.status') }}</th>
                                    <th>{{ trans('lang.re_property_plural') }}</th>
                                    <th>{{ trans('lang.re_sent_on') }}</th>
                                    <th>{{ trans('lang.active') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($rows as $r)
                                @php $st = $r['status'] ?? 'pending'; @endphp
                                <tr>
                                    <td><span class="action-btn"><a href="{{ route('re.owners.show', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>
                                        @if (in_array('re.owners.edit', $rePerms))<a href="{{ route('re.owners.edit', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>@endif</span></td>
                                    <td><a href="{{ route('re.owners.show', $r['id']) }}" class="font-semibold">{{ $r['fullName'] ?? $r['id'] }}</a>
                                        @if (!empty($r['isDocumentVerify']))<i class="mdi mdi-check-decagram" style="color:#0FBF00" title="{{ trans('lang.re_verified') }}"></i>@endif</td>
                                    <td>{{ $r['email'] ?? '' }}<div class="text-muted small">{{ RealEstate::phone($r['phone'] ?? '') }}</div></td>
                                    <td>{{ $regions[$r['regionId'] ?? '']['name'] ?? ($r['regionId'] ?? '') }}</td>
                                    <td data-order="{{ $st === 'pending' ? 0 : 1 }}"><span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_review_' . $st) }}</span></td>
                                    <td>{{ $props[$r['id']] ?? 0 }}</td>
                                    <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ RealEstate::display($r['createdAt'] ?? null) }}</td>
                                    @php $on = ($r['isActive'] ?? true) !== false; @endphp
                                    <td data-order="{{ $on ? 1 : 0 }}">@if (in_array('re.owners.edit', $rePerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('re.owners.toggle', $r['id']) }}" data-field="isActive" {{ $on ? 'checked' : '' }}><span class="slider round"></span></label>@else<span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.yes') : trans('lang.no') }}</span>@endif</td>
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
