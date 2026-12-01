@extends('layouts.app')
{{-- F5: Event Management > Event categories (laid out like the Stores list) --}}
@section('content')
@php
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $active = count(array_filter($rows, function ($r) { return ($r['isActive'] ?? true) !== false; }));
    $usedCount = count(array_filter($rows, function ($r) use ($used) { return !empty($used[$r['id']]); }));
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_category_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'category.png', 'title' => trans('lang.event_category_plural'), 'count' => count($rows), 'stats' => [
            [e(count($rows)), trans('lang.event_category_total'), 'events/cat_total.png', 'bg--1'],
            [e($active), trans('lang.active'), 'events/cat_active.png', 'bg--5'],
            [e(count($rows) - $active), trans('lang.event_switched_off'), 'events/item_off.png', 'bg--8'],
            [e($usedCount), trans('lang.event_with_events'), 'events/with_events.png', 'bg--6'],
        ]])
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_category_list') }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.event_category_help') }}</p>
                            </div>
                            <div class="card-header-right d-flex align-items-center">
                                @if (in_array('event.categories.create', $eventPerms))
                                    <div class="card-header-btn mr-3">
                                        <a class="btn-primary btn rounded-full" href="{{ route('event-categories.create') }}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.event_category_create') }}</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table id="eventCategoryTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.event_category_none') }}">
                                    <thead>
                                        <tr>
                                            @if (in_array('event.categories.delete', $eventPerms))<th class="delete-all no-sort" data-priority="1"><input type="checkbox" id="is_active"><label class="col-3 control-label" for="is_active"><a id="deleteAll" class="do_not_delete" href="javascript:void(0)" data-url="{{ route('event-categories.delete-many') }}"><i class="mdi mdi-delete"></i> {{ trans('lang.all') }}</a></label></th>@endif
                                            <th class="no-sort">{{ trans('lang.actions') }}</th>
                                            <th>{{ trans('lang.title') }}</th>
                                            <th>{{ trans('lang.event_order') }}</th>
                                            <th>{{ trans('lang.event_plural') }}</th>
                                            <th>{{ trans('lang.active') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($rows as $r)
                                        <tr>
                                            @if (in_array('event.categories.delete', $eventPerms))<td class="delete-all"><input type="checkbox" id="is_open_{{ $r['id'] }}" class="is_open" dataId="{{ $r['id'] }}"><label class="col-3 control-label" for="is_open_{{ $r['id'] }}"></label></td>@endif
                                            <td>
                                                <span class="action-btn">
                                                    @if (in_array('event.categories.edit', $eventPerms))
                                                        <a href="{{ route('event-categories.edit', $r['id']) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.edit') }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                                    @endif
                                                    @if (in_array('event.categories.delete', $eventPerms) && empty($used[$r['id']]))
                                                        <form method="POST" action="{{ route('event-categories.delete', $r['id']) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.event_delete_confirm')) }})">
                                                            @csrf
                                                            <a href="javascript:void(0)" onclick="$(this).closest('form').submit()" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.delete') }}" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>
                                                        </form>
                                                    @endif
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if (!empty($r['photo']))<img src="{{ $r['photo'] }}" alt="" class="mr-2" style="width:50px;height:50px;object-fit:cover;border-radius:6px">@endif
                                                    <div><span class="font-semibold">{{ $r['title'] ?? '' }}</span>@if (!empty($r['description']))<div class="text-muted small">{{ $r['description'] }}</div>@endif</div>
                                                </div>
                                            </td>
                                            <td>{{ (int)($r['order'] ?? 0) }}</td>
                                            <td>{{ $used[$r['id']] ?? 0 }}</td>
                                            <td data-order="{{ ($r['isActive'] ?? true) !== false ? 1 : 0 }}">@if (in_array('event.categories.edit', $eventPerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('event-categories.toggle', $r['id']) }}" data-field="isActive" {{ (($r['isActive'] ?? true) !== false) ? 'checked' : '' }}><span class="slider round"></span></label>@else{!! (($r['isActive'] ?? true) !== false) ? '<span class="badge badge-success">' . e(trans('lang.yes')) . '</span>' : '<span class="badge badge-secondary">' . e(trans('lang.no')) . '</span>' !!}@endif</td>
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
@endsection
