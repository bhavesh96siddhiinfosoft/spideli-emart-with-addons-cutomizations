@extends('layouts.app')
{{-- Carpool > Vehicle Type / Vehicle Brand / Vehicle Model (user, 11 Dec, D30): Carpool's own lists, as Poolmate's admin, in the
     Vehicle Make page's frame (icon, title, count; a card with its title, help and Add button; a DataTable with the status switch,
     delete all). An empty list offers to copy today's shared list once. --}}
@section('content')
@php
    $perms = json_decode((string)session('user_permissions'), true) ?: [];
    $canEdit = in_array('cp.rides.edit', $perms, true);
    $title = trans('lang.' . $k['title']);
    $cols = $kind === 'types' ? 2 : ($kind === 'models' ? 2 : 1);   // data columns before the status
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => $title])
    <div class="container-fluid">
        @include('carpool._frame_head', ['title' => $title, 'count' => count($rows), 'img' => $k['img'], 'countId' => 'cp_cat_count'])
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ $title }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.' . $k['title'] . '_help') }}</p>
                            </div>
                            @if ($canEdit)
                            <div class="card-header-right d-flex align-items-center">
                                @if (!$rows)
                                    <div class="card-header-btn mr-3">
                                        <form method="POST" action="{{ route($k['route'] . '.copy') }}" id="cp_cat_copy">@csrf
                                            <button type="submit" class="btn-primary btn rounded-full">{{ trans('lang.cp_cat_copy_' . $kind) }}</button></form>
                                    </div>
                                @endif
                                <div class="card-header-btn mr-3">
                                    <a class="btn-primary btn rounded-full" href="{{ route($k['route'] . '.create') }}" id="cp_cat_add"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.' . $k['title'] . '_add') }}</a>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="card-body">
                            <div class="table-responsive m-t-10">
                                <table id="cp_cat" class="display nowrap table table-hover table-striped table-bordered table table-striped" cellspacing="0" width="100%" data-empty="{{ trans('lang.cp_cat_none') }}">
                                    <thead>
                                    <tr>
                                        @if ($canEdit)
                                        <th class="delete-all no-sort">
                                            <input type="checkbox" id="is_active">
                                            <label class="col-3 control-label" for="is_active">
                                                <a id="deleteAll" class="do_not_delete" href="javascript:void(0)"><i class="fa fa-trash"></i> {{ trans('lang.all') }}</a>
                                            </label>
                                        </th>
                                        @endif
                                        <th>{{ trans('lang.name') }}</th>
                                        @if ($kind === 'types')<th>{{ trans('lang.cp_cat_price_per_km') }}</th>@endif
                                        @if ($kind === 'models')<th>{{ trans('lang.cp_brand') }}</th>@endif
                                        <th>{{ trans('lang.status') }}</th>
                                        @if ($canEdit)<th class="no-sort">{{ trans('lang.actions') }}</th>@endif
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($rows as $id => $r)
                                        <tr id="cat_{{ $id }}">
                                            @if ($canEdit)
                                            <td class="delete-all"><input type="checkbox" id="is_open_{{ $id }}" class="is_open" dataId="{{ $id }}"><label class="col-3 control-label" for="is_open_{{ $id }}"></label></td>
                                            @endif
                                            <td data-order="{{ mb_strtolower($r['name']) }}">@if ($canEdit)<a href="{{ route($k['route'] . '.edit', $id) }}">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif</td>
                                            @if ($kind === 'types')<td data-order="{{ (float)$r['pricePerKm'] }}">{{ rtrim(rtrim(number_format((float)$r['pricePerKm'], 2, '.', ''), '0'), '.') }}</td>@endif
                                            @if ($kind === 'models')<td>{{ $brands[$r['brandId']]['name'] ?? $r['brandName'] }}</td>@endif
                                            <td data-order="{{ $r['active'] ? 1 : 0 }}">
                                                <label class="switch"><input type="checkbox" class="cp-cat-switch" name="isSwitch" data-url="{{ route($k['route'] . '.toggle', $id) }}" {{ $r['active'] ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}><span class="slider round"></span></label>
                                            </td>
                                            @if ($canEdit)
                                            <td><span class="action-btn">
                                                <a href="{{ route($k['route'] . '.edit', $id) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                                <a href="javascript:void(0)" class="delete-btn cp-cat-delete" data-url="{{ route($k['route'] . '.delete', $id) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>
                                            </span></td>
                                            @endif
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
        <form method="POST" action="" id="cp_cat_delete_one" class="d-none">@csrf</form>
        <form method="POST" action="{{ route($k['route'] . '.deleteMany') }}" id="cp_cat_delete_many" class="d-none">@csrf</form>
    </div>
</div>
@endsection
@section('scripts')
<script>
    $(function () {
        var lang = $.extend(true, {}, typeof datatableLang !== 'undefined' ? datatableLang : {});
        lang.emptyTable = $('#cp_cat').data('empty');
        var table = $('#cp_cat').DataTable({ order: [], responsive: true, language: lang, columnDefs: [{ orderable: false, targets: 'no-sort' }] });
        table.on('search.dt', function () { $('#cp_cat_count').text(table.rows({ search: 'applied' }).count()); });
        $('[data-toggle="tooltip"]').tooltip();
        $(document).on('change', '#cp_cat .cp-cat-switch', function () {
            var box = this, on = box.checked;
            $.ajax({ url: $(box).data('url'), method: 'POST', dataType: 'json', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, data: { active: on ? 1 : 0 } })
                .fail(function () { box.checked = !on; alert({!! json_encode(trans('lang.cp_read_error')) !!}); });
        });
        $(document).on('click', '#cp_cat .cp-cat-delete', function () {
            if (confirm({!! json_encode(trans('lang.cp_cat_delete_confirm')) !!})) { $('#cp_cat_delete_one').attr('action', $(this).data('url')).trigger('submit'); }
        });
        $('#is_active').on('click', function () { $('#cp_cat .is_open').prop('checked', $(this).prop('checked')); });
        $('#deleteAll').on('click', function () {
            var ticked = $('#cp_cat .is_open:checked');
            if (!ticked.length) { alert({!! json_encode(trans('lang.select_delete_alert')) !!}); return; }
            if (!confirm({!! json_encode(trans('lang.selected_delete_alert')) !!})) { return; }
            var form = $('#cp_cat_delete_many');
            ticked.each(function () { $('<input type="hidden" name="ids[]">').val($(this).attr('dataId')).appendTo(form); });
            form.trigger('submit');
        });
    });
</script>
@endsection
