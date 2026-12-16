@extends('layouts.app')
{{-- Commodities > Categories, or Commodities > Products (client's answer 3; each on its own page and menu, user 16 Dec): the
     categories (name, order, status) or the raw materials customers choose from (name, category, units, status), in the panel's
     list frame (search, sort, pages, status switch). Needs $kind (categories | products), $list, $cats. --}}
@section('content')
@php
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('com.products.edit', $perms, true);
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_' . $kind)])
    <div class="container-fluid">
        @include('carpool._frame_head', ['title' => trans('lang.com_' . $kind), 'count' => count($list), 'ri' => $kind === 'categories' ? 'ri-price-tag-3-fill' : 'ri-plant-fill', 'countId' => 'com_' . $kind . '_count'])
        <div class="table-list">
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
                    @if ($kind === 'products' && !$cats)<div class="alert alert-info" id="com_cats_first">{{ trans('lang.com_categories_first') }} <a href="{{ route('com.categories') }}">{{ trans('lang.com_categories') }}</a></div>@endif
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_{{ $kind }}" data-empty="{{ trans('lang.com_none_yet') }}">
                            <thead><tr>
                                @if ($canEdit)<th class="delete-all no-sort"><input type="checkbox" id="is_active"><label class="col-3 control-label" for="is_active"><a id="deleteAll" class="do_not_delete" href="javascript:void(0)"><i class="fa fa-trash"></i> {{ trans('lang.all') }}</a></label></th>@endif
                                <th>{{ trans('lang.name') }}</th>
                                @if ($kind === 'products')<th>{{ trans('lang.com_category') }}</th><th>{{ trans('lang.com_units') }}</th>@else<th>{{ trans('lang.com_order') }}</th>@endif
                                <th>{{ trans('lang.status') }}</th>@if ($canEdit)<th class="no-sort">{{ trans('lang.actions') }}</th>@endif</tr></thead>
                            <tbody>
                            @foreach ($list as $id => $r)
                                <tr id="{{ $kind }}_{{ $id }}">
                                    @if ($canEdit)<td class="delete-all"><input type="checkbox" id="is_open_{{ $id }}" class="is_open" dataId="{{ $id }}"><label class="col-3 control-label" for="is_open_{{ $id }}"></label></td>@endif
                                    <td>@if ($canEdit)<a href="{{ route('com.products.edit', [$kind, $id]) }}">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</td>
                                    @if ($kind === 'products')<td>{{ $cats[$r['categoryId']]['name'] ?? '' }}</td><td style="white-space:normal">{{ implode(', ', $r['units']) }}</td>@else<td data-order="{{ $r['order'] }}">{{ $r['order'] }}</td>@endif
                                    <td data-order="{{ $r['active'] ? 1 : 0 }}"><label class="switch"><input type="checkbox" class="com-switch" data-url="{{ route('com.products.toggle', [$kind, $id]) }}" {{ $r['active'] ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}><span class="slider round"></span></label></td>
                                    @if ($canEdit)<td><span class="action-btn">
                                        <a href="{{ route('com.products.edit', [$kind, $id]) }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                        <a href="javascript:void(0)" class="delete-btn com-delete" data-url="{{ route('com.products.delete', [$kind, $id]) }}" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>
                                    </span></td>@endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <form method="POST" action="" id="com_delete_one" class="d-none">@csrf</form>
        <form method="POST" action="{{ route('com.products.deleteMany', $kind) }}" id="com_delete_many" class="d-none">@csrf</form>
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
<script>
    $(document).on('change', '.com-switch', function () {
        var box = this, on = box.checked;
        $.ajax({ url: $(box).data('url'), method: 'POST', dataType: 'json', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, data: { active: on ? 1 : 0 } })
            .done(function (r) { if (r && r.message) { alert(r.message); } })   /* a category switched off: its products too */
            .fail(function (x) { box.checked = !on; alert((x.responseJSON && x.responseJSON.message) || {!! json_encode(trans('lang.com_read_error')) !!}); });
    });
    $(document).on('click', '.com-delete', function () {
        if (confirm({!! json_encode(trans('lang.com_delete_confirm')) !!})) { $('#com_delete_one').attr('action', $(this).data('url')).trigger('submit'); }
    });
    $(document).on('click', '#is_active', function () { $('#com_{{ $kind }} .is_open').prop('checked', $(this).prop('checked')); });
    $(document).on('click', '#deleteAll', function (e) {
        e.preventDefault();
        var ticked = $('#com_{{ $kind }} .is_open:checked');
        if (!ticked.length) { alert({!! json_encode(trans('lang.select_delete_alert')) !!}); return; }
        if (!confirm({!! json_encode(trans('lang.selected_delete_alert')) !!})) { return; }
        var form = $('#com_delete_many');
        ticked.each(function () { $('<input type="hidden" name="ids[]">').val($(this).attr('dataId')).appendTo(form); });
        form.trigger('submit');
    });
</script>
@endsection
