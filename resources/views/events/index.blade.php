@extends('layouts.app')
{{-- F5: Event Management > Events (laid out like the Stores list) --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $states = ['available', 'almost_sold_out', 'sold_out', 'postponed', 'canceled', 'ended'];
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_plural')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'calendar.png', 'title' => trans('lang.event_plural'), 'count' => count($rows), 'stats' => [
            [e($summary['total']), trans('lang.event_total_events'), 'events/ev_total.png', 'bg--1'],
            [e($summary['onSale']), trans('lang.event_on_sale_now'), 'events/ev_on_sale.png', 'bg--5'],
            [e($summary['tickets']), trans('lang.event_tickets_sold'), 'events/ev_sold.png', 'bg--6'],
            [e($summary['stopped']), trans('lang.event_postponed_canceled'), 'events/ev_stopped.png', 'bg--8'],
        ]])
        @if (!$sections)
            <div class="alert alert-warning">{{ trans('lang.event_no_section') }}</div>
        @endif
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_list') }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.event_list_help') }}</p>
                            </div>
                            <div class="card-header-right d-flex align-items-center">
                                <form method="GET" action="{{ route('events') }}" class="d-flex align-items-center" id="eventFilter">
                                    <div class="select-box pl-3">
                                        <select name="status" class="form-control" id="event_status_filter" onchange="this.form.submit()">
                                            <option value="">{{ trans('lang.event_all_statuses') }}</option>
                                            @foreach ($states as $s)
                                                <option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.event_state_' . $s) }}</option>
                                            @endforeach
                                            <option value="draft" {{ $f['status'] === 'draft' ? 'selected' : '' }}>{{ trans('lang.event_draft') }}</option>
                                        </select>
                                    </div>
                                    <div class="select-box pl-3">
                                        <select name="category" class="form-control" onchange="this.form.submit()">
                                            <option value="">{{ trans('lang.event_all_categories') }}</option>
                                            @foreach ($categories as $id => $c)
                                                <option value="{{ $id }}" {{ $f['category'] === $id ? 'selected' : '' }}>{{ $c['name'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </form>
                                @if (in_array('events.create', $eventPerms))
                                    <div class="card-header-btn ml-3 mr-3">
                                        <a class="btn-primary btn rounded-full" href="{{ route('events.create') }}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.event_create') }}</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table id="eventTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.event_none') }}">
                                    <thead>
                                        <tr>
                                            @if (in_array('events.delete', $eventPerms))<th class="delete-all no-sort" data-priority="1"><input type="checkbox" id="is_active"><label class="col-3 control-label" for="is_active"><a id="deleteAll" class="do_not_delete" href="javascript:void(0)" data-url="{{ route('events.delete-many') }}"><i class="mdi mdi-delete"></i> {{ trans('lang.all') }}</a></label></th>@endif
                                            <th class="no-sort" data-priority="1">{{ trans('lang.actions') }}</th>
                                            <th data-priority="1">{{ trans('lang.event_info') }}</th>
                                            <th data-priority="5">{{ trans('lang.event_date') }}</th>
                                            <th data-priority="7">{{ trans('lang.event_from_price') }}</th>
                                            <th data-priority="6">{{ trans('lang.event_tickets_sold') }}</th>
                                            <th data-priority="4">{{ trans('lang.status') }}</th>
                                            <th data-priority="2">{{ trans('lang.event_published') }}</th>
                                            <th data-priority="3">{{ trans('lang.event_featured') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($rows as $e)
                                        <tr>
                                            @if (in_array('events.delete', $eventPerms))<td class="delete-all">@if ((int)($e['ticketsSold'] ?? 0) === 0)<input type="checkbox" id="is_open_{{ $e['id'] }}" class="is_open" dataId="{{ $e['id'] }}"><label class="col-3 control-label" for="is_open_{{ $e['id'] }}"></label>@endif</td>@endif
                                            <td>
                                                <span class="action-btn">
                                                    <a href="{{ route('events.show', $e['id']) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.view') }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>
                                                    @if (in_array('events.edit', $eventPerms))
                                                        <a href="{{ route('events.edit', $e['id']) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.edit') }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                                    @endif
                                                    @if (in_array('events.delete', $eventPerms) && (int)($e['ticketsSold'] ?? 0) === 0)
                                                        <form method="POST" action="{{ route('events.delete', $e['id']) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.event_delete_confirm')) }})">
                                                            @csrf
                                                            <a href="javascript:void(0)" onclick="$(this).closest('form').submit()" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.delete') }}" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>
                                                        </form>
                                                    @endif
                                                </span>
                                            </td>
                                            <td style="white-space:normal;min-width:240px">
                                                <div class="d-flex align-items-center">
                                                    @if (!empty($e['image']))<img src="{{ $e['image'] }}" alt="" class="img-circle img-size-32 mr-2" style="width:50px;height:50px;object-fit:cover;border-radius:6px">@endif
                                                    <div>
                                                        <a href="{{ route('events.show', $e['id']) }}" class="font-semibold">{{ $e['title'] ?? '' }}</a>
                                                        <div class="small text-muted">{{ $e['categoryName'] ?? '' }} · {{ $e['organizerName'] ?? '' }} · {{ $regions[$e['regionId'] ?? '']['name'] ?? '' }}</div>
                                                        @if (!empty($e['venueName']))<div class="small text-muted"><i class="mdi mdi-map-marker"></i> {{ $e['venueName'] }}</div>@endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-order="{{ ($e['startAt'] ?? null) instanceof \DateTimeInterface ? $e['startAt']->getTimestamp() : 0 }}">{{ EventTickets::display($e['startAt'] ?? null, $e['timezone'] ?? null) }}</td>
                                            <td data-order="{{ $e['fromPrice'] ?? 0 }}">{{ isset($e['fromPrice']) && $e['fromPrice'] !== null ? EventTickets::amount($e['fromPrice'], $e['currency'] ?? '') : '' }}</td>
                                            <td data-order="{{ (int)($e['ticketsSold'] ?? 0) }}">{{ (int)($e['ticketsSold'] ?? 0) }} / {{ (int)($e['totalQuantity'] ?? 0) }}</td>
                                            <td>@include('events._pill', ['state' => EventTickets::availability($e)])</td>
                                            <td data-order="{{ !empty($e['isPublished']) ? 1 : 0 }}">@if (in_array('events.edit', $eventPerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('events.toggle', $e['id']) }}" data-field="isPublished" {{ !empty($e['isPublished']) ? 'checked' : '' }}><span class="slider round"></span></label>@else{!! !empty($e['isPublished']) ? '<span class="badge badge-success">' . e(trans('lang.yes')) . '</span>' : '<span class="badge badge-secondary">' . e(trans('lang.event_draft')) . '</span>' !!}@endif</td>
                                            <td data-order="{{ !empty($e['isFeatured']) ? 1 : 0 }}">@if (in_array('events.edit', $eventPerms))<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('events.toggle', $e['id']) }}" data-field="isFeatured" {{ !empty($e['isFeatured']) ? 'checked' : '' }}><span class="slider round"></span></label>@else{!! !empty($e['isFeatured']) ? '<span class="badge badge-success">' . e(trans('lang.yes')) . '</span>' : '<span class="badge badge-secondary">' . e(trans('lang.no')) . '</span>' !!}@endif</td>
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
