@extends('layouts.app')
{{-- F5: Event Management > Organizers --}}
@section('content')
@php $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: []; @endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_organizer_plural'), 'tab' => 'organizers'])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-dark-2 mb-1 h4">{{ trans('lang.event_organizer_plural') }} <span class="counter ml-2">{{ count($rows) }}</span></h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.event_organizer_help') }}</p>
                </div>
                @if (in_array('event.organizers.create', $eventPerms))
                    <a class="btn btn-primary" href="{{ route('event-organizers.create') }}"><i class="mdi mdi-plus mr-1"></i>{{ trans('lang.event_organizer_create') }}</a>
                @endif
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="eventOrganizerTable">
                        <thead><tr><th>{{ trans('lang.event_logo') }}</th><th>{{ trans('lang.name') }}</th><th>{{ trans('lang.event_contact') }}</th><th>{{ trans('lang.event_plural') }}</th><th>{{ trans('lang.active') }}</th><th>{{ trans('lang.actions') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td>@if (!empty($r['logo']))<img src="{{ $r['logo'] }}" alt="" style="width:50px;height:50px;object-fit:cover" class="rounded">@endif</td>
                                <td><strong>{{ $r['name'] ?? '' }}</strong>@if (!empty($r['website']))<div class="small"><a href="{{ $r['website'] }}" target="_blank" rel="noopener noreferrer">{{ $r['website'] }}</a></div>@endif</td>
                                <td>{{ $r['phone'] ?? '' }}@if (!empty($r['email']))<div class="small">{{ $r['email'] }}</div>@endif</td>
                                <td>{{ $used[$r['id']] ?? 0 }}</td>
                                <td>@if (($r['isActive'] ?? true) !== false)<span class="badge badge-success">{{ trans('lang.yes') }}</span>@else<span class="badge badge-secondary">{{ trans('lang.no') }}</span>@endif</td>
                                <td class="action-btn">
                                    @if (in_array('event.organizers.edit', $eventPerms))
                                        <a href="{{ route('event-organizers.edit', $r['id']) }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                    @endif
                                    @if (in_array('event.organizers.delete', $eventPerms) && empty($used[$r['id']]))
                                        <form method="POST" action="{{ route('event-organizers.delete', $r['id']) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.event_delete_confirm')) }})">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.event_organizer_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
