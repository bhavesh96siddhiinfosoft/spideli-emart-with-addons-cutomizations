@extends('layouts.app')
{{-- Commodities > Products (client's answer 3): the categories and the raw materials customers choose from, each with the units
     it can be sold in, in the panel's list frame (search, sort, pages, status switch). --}}
@section('content')
@php
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('com.products.edit', $perms, true);
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_products')])
    <div class="container-fluid">
        @include('carpool._frame_head', ['title' => trans('lang.com_products'), 'count' => count($prods), 'ri' => 'ri-plant-fill', 'countId' => 'com_prod_count'])
        <div class="table-list">
            @foreach (['products' => $prods, 'categories' => $cats] as $kind => $list)
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-0">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_list_' . $kind) }}</h3>
                        <p class="mb-0 text-dark-2">{{ trans('lang.com_list_' . $kind . '_help') }}</p>
                    </div>
                    @if ($canEdit)
                    <div class="card-header-right d-flex align-items-center"><div class="card-header-btn mr-3">
                        <a class="btn-primary btn rounded-full" href="{{ route('com.products.create', $kind) }}" id="com_add_{{ $kind }}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.com_add_' . $kind) }}</a>
                    </div></div>
                    @endif
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_{{ $kind }}" data-empty="{{ trans('lang.com_none_yet') }}">
                            <thead><tr><th>{{ trans('lang.name') }}</th>
                                @if ($kind === 'products')<th>{{ trans('lang.com_category') }}</th><th>{{ trans('lang.com_units') }}</th>@else<th>{{ trans('lang.com_order') }}</th>@endif
                                <th>{{ trans('lang.status') }}</th>@if ($canEdit)<th class="no-sort">{{ trans('lang.actions') }}</th>@endif</tr></thead>
                            <tbody>
                            @foreach ($list as $id => $r)
                                <tr id="{{ $kind }}_{{ $id }}">
                                    <td>@if ($canEdit)<a href="{{ route('com.products.edit', [$kind, $id]) }}">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</td>
                                    @if ($kind === 'products')<td>{{ $cats[$r['categoryId']]['name'] ?? '' }}</td><td style="white-space:normal">{{ implode(', ', $r['units']) }}</td>@else<td data-order="{{ $r['order'] }}">{{ $r['order'] }}</td>@endif
                                    <td data-order="{{ $r['active'] ? 1 : 0 }}"><label class="switch"><input type="checkbox" class="com-switch" data-url="{{ route('com.products.toggle', [$kind, $id]) }}" {{ $r['active'] ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}><span class="slider round"></span></label></td>
                                    @if ($canEdit)<td><span class="action-btn">
                                        <a href="{{ route('com.products.edit', [$kind, $id]) }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                        <form method="POST" action="{{ route('com.products.delete', [$kind, $id]) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.com_delete_confirm')) }})">@csrf<button type="submit" class="btn btn-link p-0 delete-btn" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></form>
                                    </span></td>@endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
<script>
    $(document).on('change', '.com-switch', function () {
        var box = this, on = box.checked;
        $.ajax({ url: $(box).data('url'), method: 'POST', dataType: 'json', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, data: { active: on ? 1 : 0 } })
            .fail(function () { box.checked = !on; alert({!! json_encode(trans('lang.com_read_error')) !!}); });
    });
</script>
@endsection
