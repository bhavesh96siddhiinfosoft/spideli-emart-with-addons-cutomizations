@extends('layouts.app')
{{-- F5: Event Management > Events --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $states = ['available', 'almost_sold_out', 'sold_out', 'postponed', 'canceled', 'ended'];
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_plural'), 'tab' => 'events'])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-dark-2 mb-1 h4">{{ trans('lang.event_plural') }} <span class="counter ml-2">{{ count($rows) }}</span></h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.event_list_help') }}</p>
                </div>
                @if (in_array('events.create', $eventPerms))
                    <a class="btn btn-primary" href="{{ route('events.create') }}"><i class="mdi mdi-plus mr-1"></i>{{ trans('lang.event_create') }}</a>
                @endif
            </div>
            <div class="card-body">
                @if (!$sections)
                    <div class="alert alert-warning">{{ trans('lang.event_no_section') }}</div>
                @endif
                <form method="GET" action="{{ route('events') }}" class="form-inline mb-3" id="eventFilter">
                    <input type="text" name="q" value="{{ $f['q'] }}" class="form-control mr-2 mb-2" placeholder="{{ trans('lang.search') }}">
                    <select name="status" class="form-control mr-2 mb-2" id="event_status_filter">
                        <option value="">{{ trans('lang.event_all_statuses') }}</option>
                        @foreach ($states as $s)
                            <option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.event_state_' . $s) }}</option>
                        @endforeach
                        <option value="draft" {{ $f['status'] === 'draft' ? 'selected' : '' }}>{{ trans('lang.event_draft') }}</option>
                    </select>
                    <select name="category" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('lang.event_all_categories') }}</option>
                        @foreach ($categories as $id => $c)
                            <option value="{{ $id }}" {{ $f['category'] === $id ? 'selected' : '' }}>{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary mb-2">{{ trans('lang.event_filter') }}</button>
                </form>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="eventTable">
                        <thead><tr>
                            <th>{{ trans('lang.image') }}</th><th>{{ trans('lang.event_singular') }}</th><th>{{ trans('lang.event_date') }}</th>
                            <th>{{ trans('lang.event_venue') }}</th><th>{{ trans('lang.event_from_price') }}</th><th>{{ trans('lang.event_tickets_sold') }}</th>
                            <th>{{ trans('lang.status') }}</th><th>{{ trans('lang.event_published') }}</th><th>{{ trans('lang.actions') }}</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($rows as $e)
                            <tr>
                                <td>@if (!empty($e['image']))<img src="{{ $e['image'] }}" alt="" style="width:70px;height:50px;object-fit:cover" class="rounded">@endif</td>
                                <td><a href="{{ route('events.show', $e['id']) }}"><strong>{{ $e['title'] ?? '' }}</strong></a>
                                    <div class="small text-muted">{{ $e['categoryName'] ?? '' }} · {{ $e['organizerName'] ?? '' }} · {{ $regions[$e['regionId'] ?? '']['name'] ?? '' }}</div></td>
                                <td>{{ EventTickets::display($e['startAt'] ?? null, $e['timezone'] ?? null) }}</td>
                                <td>{{ $e['venueName'] ?? '' }}</td>
                                <td>{{ isset($e['fromPrice']) && $e['fromPrice'] !== null ? EventTickets::amount($e['fromPrice'], $e['currency'] ?? '') : '' }}</td>
                                <td>{{ (int)($e['ticketsSold'] ?? 0) }} / {{ (int)($e['totalQuantity'] ?? 0) }}</td>
                                <td>@include('events._pill', ['state' => EventTickets::availability($e)])</td>
                                <td>@if (!empty($e['isPublished']))<span class="badge badge-success">{{ trans('lang.yes') }}</span>@else<span class="badge badge-secondary">{{ trans('lang.event_draft') }}</span>@endif</td>
                                <td class="action-btn">
                                    <a href="{{ route('events.show', $e['id']) }}" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>
                                    @if (in_array('events.edit', $eventPerms))
                                        <a href="{{ route('events.edit', $e['id']) }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                    @endif
                                    @if (in_array('events.delete', $eventPerms) && (int)($e['ticketsSold'] ?? 0) === 0)
                                        <form method="POST" action="{{ route('events.delete', $e['id']) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.event_delete_confirm')) }})">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-muted">{{ trans('lang.event_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
