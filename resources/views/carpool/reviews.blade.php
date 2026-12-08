@extends('layouts.app')
{{-- Carpool > Reviews (carpool_reviews): the ratings passengers and drivers give each other after a ride; an abusive one
     can be removed (its rating taken out of the person's total). --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $cpPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_review_plural')])
    <div class="container-fluid">
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_review_plural') }}</h3></div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered table event-datatable" width="100%" data-empty="{{ trans('lang.cp_no_reviews') }}">
                            <thead><tr><th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.cp_from') }}</th><th>{{ trans('lang.cp_to') }}</th><th>{{ trans('lang.cp_rating') }}</th><th>{{ trans('lang.cp_comment') }}</th><th>{{ trans('lang.cp_date') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $r)
                                <tr>
                                    <td>@if (in_array('cp.reviews.delete', $cpPerms))
                                        <form method="POST" action="{{ route('cp.reviews.delete', $r['id']) }}" class="d-inline cp-confirm-form" data-confirm="{{ trans('lang.cp_review_remove_confirm') }}">@csrf
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="{{ trans('lang.cp_remove') }}"><i class="mdi mdi-delete"></i></button></form>@endif
                                        @if (!empty($r['rideId']) && in_array('cp.rides', $cpPerms))<a href="{{ route('cp.rides.show', $r['rideId']) }}" title="{{ trans('lang.cp_ride') }}"><i class="mdi mdi-routes"></i></a>@endif</td>
                                    <td>{{ Carpool::personName($users[$r['fromId'] ?? ''] ?? null) }}</td>
                                    <td>{{ Carpool::personName($users[$r['toId'] ?? ''] ?? null) }}</td>
                                    <td data-order="{{ (float)($r['rating'] ?? 0) }}">{{ is_numeric($r['rating'] ?? null) ? str_repeat('★', (int)round($r['rating'])) . ' ' . $r['rating'] : '' }}</td>
                                    <td style="white-space:normal;max-width:360px">{{ is_string($r['comment'] ?? null) ? $r['comment'] : '' }}</td>
                                    <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ Carpool::display($r['createdAt'] ?? null) }}</td>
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
@include('carpool._js')
@endsection
