@extends('layouts.app')
{{-- Real Estate > Property types (RE2), laid out like the Event categories list --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $active = count(array_filter($rows, function ($r) { return ($r['isActive'] ?? true) !== false; }));
    $land = count(array_filter($rows, function ($r) { return ($r['kind'] ?? '') === 'land'; }));
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_type_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'category.png', 'title' => trans('lang.re_type_plural'), 'count' => count($rows), 'stats' => [
            [e(count($rows)), trans('lang.re_type_total'), 'events/cat_total.png', 'bg--1'],
            [e($active), trans('lang.active'), 'events/cat_active.png', 'bg--5'],
            [e($land), trans('lang.re_kind_land'), 'events/with_events.png', 'bg--6'],
            [e(count($rows) - $land), trans('lang.re_kind_building'), 'events/ev_total.png', 'bg--8'],
        ]])
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_type_list') }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.re_type_help') }}</p>
                            </div>
                            <div class="card-header-right d-flex align-items-center">
                                @if (in_array('re.types.create', $rePerms) && $missing)
                                    <form method="POST" action="{{ route('re.types.seed') }}" class="mr-3">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-primary rounded-full" title="{{ implode(', ', array_column($missing, 2)) }}"><i class="mdi mdi-playlist-plus mr-2"></i>{{ trans('lang.re_types_add_defaults', ['n' => count($missing)]) }}</button>
                                    </form>
                                @endif
                                @if (in_array('re.types.create', $rePerms))
                                    <div class="card-header-btn mr-3">
                                        <a class="btn-primary btn rounded-full" href="{{ route('re.types.create') }}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.re_type_create') }}</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table id="reTypeTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.re_type_none') }}">
                                    <thead>
                                        <tr>
                                            <th class="no-sort">{{ trans('lang.actions') }}</th>
                                            <th>{{ trans('lang.re_name') }}</th>
                                            <th>{{ trans('lang.re_kind') }}</th>
                                            <th>{{ trans('lang.re_order') }}</th>
                                            <th>{{ trans('lang.re_property_plural') }}</th>
                                            <th>{{ trans('lang.active') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($rows as $r)
                                        @php $on = ($r['isActive'] ?? true) !== false; @endphp
                                        <tr>
                                            <td>
                                                <span class="action-btn">
                                                    @if (in_array('re.types.edit', $rePerms))
                                                        <a href="{{ route('re.types.edit', $r['id']) }}" data-toggle="tooltip" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                                    @endif
                                                    @if (in_array('re.types.delete', $rePerms) && empty($used[$r['id']]))
                                                        <form method="POST" action="{{ route('re.types.delete', $r['id']) }}" class="d-inline re-confirm-form" data-confirm="{{ trans('lang.re_delete_confirm') }}">
                                                            @csrf
                                                            <a href="javascript:void(0)" onclick="$(this).closest('form').submit()" data-toggle="tooltip" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>
                                                        </form>
                                                    @endif
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if (!empty($r['photo']))<img src="{{ $r['photo'] }}" alt="" class="mr-2 re-thumb">@endif
                                                    <div>
                                                        <span class="font-semibold">{{ RealEstate::typeName($r) }}</span>
                                                        <div class="text-muted small">{{ implode(' · ', array_filter([$r['names']['en'] ?? '', $r['names']['fr'] ?? '', $r['names']['ar'] ?? ''])) }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ trans('lang.re_kind_' . (($r['kind'] ?? '') === 'land' ? 'land' : 'building')) }}</td>
                                            <td>{{ (int)($r['order'] ?? 0) }}</td>
                                            <td>{{ $used[$r['id']] ?? 0 }}</td>
                                            <td data-order="{{ $on ? 1 : 0 }}">@if (in_array('re.types.edit', $rePerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('re.types.toggle', $r['id']) }}" data-field="isActive" {{ $on ? 'checked' : '' }}><span class="slider round"></span></label>@else<span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.yes') : trans('lang.no') }}</span>@endif</td>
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
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
@include('events._list_js')
@include('realestate._upload')
@endsection
