@extends('layouts.app')
{{-- Car Rental > Features (R4): the list the owners tick on their vehicles (air conditioning, GPS, child seat...). Add, rename,
     order, switch off; a feature no listing uses can be deleted. --}}
@section('content')
@php
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('rm.features.edit', $perms);
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => trans('lang.rm_feature_plural')])
    <div class="container-fluid">
        @if ($canEdit)
        <div class="card border">
            <div class="card-body">
                <form method="POST" action="{{ route('rm.features.save') }}" class="form-inline" id="rm_feature_add" style="gap:8px">@csrf
                    <input type="text" class="form-control" name="name" maxlength="60" required placeholder="{{ trans('lang.rm_feature_name') }}" aria-label="{{ trans('lang.rm_feature_name') }}">
                    <input type="number" class="form-control" name="order" min="0" max="999" style="width:100px" placeholder="{{ trans('lang.rm_order') }}" aria-label="{{ trans('lang.rm_order') }}">
                    <button type="submit" class="btn btn-primary"><i class="mdi mdi-plus"></i> {{ trans('lang.rm_feature_add') }}</button>
                    <span class="text-muted small">{{ trans('lang.rm_feature_examples') }}</span>
                </form>
            </div>
        </div>
        @endif
        <div class="card border">
            <div class="card-header border-0"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.rm_feature_plural') }}</h3><p class="mb-0 text-dark-2">{{ trans('lang.rm_feature_help') }}</p></div>
            <div class="card-body">
                <table class="table table-bordered" id="rm_features">
                    <thead><tr><th>{{ trans('lang.rm_feature_name') }}</th><th style="width:110px">{{ trans('lang.rm_order') }}</th><th style="width:120px">{{ trans('lang.rm_used_by') }}</th><th style="width:90px">{{ trans('lang.active') }}</th>@if ($canEdit)<th style="width:220px">{{ trans('lang.actions') }}</th>@endif</tr></thead>
                    <tbody>
                    @forelse ($rows as $id => $f)
                        <tr id="feature_{{ $id }}">
                            @if ($canEdit)
                                <td colspan="2"><form method="POST" action="{{ route('rm.features.save') }}" class="d-flex" style="gap:6px" id="rm_feature_form_{{ $id }}">@csrf<input type="hidden" name="id" value="{{ $id }}">
                                    <input type="text" class="form-control" name="name" maxlength="60" required value="{{ $f['name'] ?? '' }}" aria-label="{{ trans('lang.rm_feature_name') }}">
                                    <input type="number" class="form-control" name="order" min="0" max="999" style="width:100px" value="{{ (int)($f['order'] ?? 0) }}" aria-label="{{ trans('lang.rm_order') }}"></form></td>
                            @else
                                <td>{{ $f['name'] ?? '' }}</td><td>{{ (int)($f['order'] ?? 0) }}</td>
                            @endif
                            <td>{{ $used[$id] ?? 0 }}</td>
                            <td>@if ($canEdit)<label class="switch"><input type="checkbox" class="event-switch" data-url="{{ route('rm.features.toggle', $id) }}" data-field="active" {{ ($f['active'] ?? true) !== false ? 'checked' : '' }}><span class="slider round"></span></label>@else{{ ($f['active'] ?? true) !== false ? trans('lang.yes') : trans('lang.no') }}@endif</td>
                            @if ($canEdit)
                                <td><button type="submit" form="rm_feature_form_{{ $id }}" class="btn btn-sm btn-primary">{{ trans('lang.save') }}</button>
                                    @if (empty($used[$id]))<form method="POST" action="{{ route('rm.features.delete', $id) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.rm_feature_delete_confirm')) }})">@csrf<button type="submit" class="btn btn-sm btn-danger">{{ trans('lang.delete') }}</button></form>@endif</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEdit ? 5 : 4 }}" class="text-center text-muted" id="rm_feature_none">{{ trans('lang.rm_feature_none') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._list_js')
@endsection
