@extends('layouts.app')
{{-- Carpool > Parcel item types (user, 10 Dec): the kinds of item travellers carry, with icon, unit, maximum weight, active and
     the price allowed per unit in each region of the Carpool section(s). Same list as the panel's other pages (user, 10 Dec):
     a data table (search, sort, pages), "All" to delete the ticked ones, a switch for the status. --}}
@section('content')
@php
    use App\Helpers\Carpool;
    $kg = function ($n) { return rtrim(rtrim(number_format((float)$n, 1, '.', ''), '0'), '.'); };
    $unitText = function ($t) use ($kg) { return $t['unit'] === 'bag' ? trans('lang.cp_unit_bag') . ' (' . $kg($t['bagKg']) . ' kg)' : trans('lang.cp_unit_' . $t['unit']); };
    $perms = json_decode((string)session('user_permissions'), true) ?: [];
    $canEdit = in_array('cp.rides.edit', $perms, true);
@endphp
<div class="page-wrapper">
    @include('carpool._top', ['pageTitle' => trans('lang.cp_item_types')])
    <div class="container-fluid">
        <div class="admin-top-section">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex top-title-section pb-4 justify-content-between">
                        <div class="d-flex top-title-left align-self-center">
                            <span class="icon mr-3"><i class="ri-archive-2-fill" style="font-size:26px;color:var(--admin-panel-color)"></i></span>
                            <h3 class="mb-0">{{ trans('lang.cp_item_types') }}</h3>
                            <span class="counter ml-3 total_count" id="cp_items_count">{{ count($types) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="table-list">
            <div class="row">
                <div class="col-12">
                    <div class="card border">
                        <div class="card-header d-flex justify-content-between align-items-center border-0">
                            <div class="card-header-title">
                                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.cp_item_types') }}</h3>
                                <p class="mb-0 text-dark-2">{{ trans('lang.cp_item_types_help') }}</p>
                            </div>
                            @if ($canEdit)
                            <div class="card-header-right d-flex align-items-center">
                                @if (!$types)
                                    <div class="card-header-btn mr-3">
                                        <form method="POST" action="{{ route('cp.items.copy') }}" id="cp_items_copy">@csrf
                                            <button type="submit" class="btn-primary btn rounded-full">{{ trans('lang.cp_item_copy') }}</button></form>
                                    </div>
                                @endif
                                <div class="card-header-btn mr-3">
                                    <a class="btn-primary btn rounded-full" href="{{ route('cp.items.create') }}" id="cp_items_add"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.cp_item_add') }}</a>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="card-body">
                            @if (!$types)<p class="text-muted mb-0" id="cp_items_none">{{ trans('lang.cp_item_none') }}</p>@endif
                            <div class="table-responsive m-t-10">
                                <table id="cp_items" class="display nowrap table table-hover table-striped table-bordered table table-striped" cellspacing="0" width="100%">
                                    <thead>
                                    <tr>
                                        @if ($canEdit)
                                        <th class="delete-all">
                                            <input type="checkbox" id="is_active">
                                            <label class="col-3 control-label" for="is_active">
                                                <a id="deleteAll" class="do_not_delete" href="javascript:void(0)"><i class="fa fa-trash"></i> {{ trans('lang.all') }}</a>
                                            </label>
                                        </th>
                                        @endif
                                        <th>{{ trans('lang.cp_parcel_item_type') }}</th>
                                        <th>{{ trans('lang.cp_parcel_unit') }}</th>
                                        <th>{{ trans('lang.cp_parcel_price_limits') }}</th>
                                        <th>{{ trans('lang.cp_item_order') }}</th>
                                        <th>{{ trans('lang.status') }}</th>
                                        @if ($canEdit)<th>{{ trans('lang.actions') }}</th>@endif
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($types as $id => $t)
                                        @php $per = trans('lang.cp_per_' . $t['unit']); $shown = 0; @endphp
                                        <tr id="item_{{ $id }}">
                                            @if ($canEdit)
                                            <td class="delete-all"><input type="checkbox" id="is_open_{{ $id }}" class="is_open" dataId="{{ $id }}"><label class="col-3 control-label" for="is_open_{{ $id }}"></label></td>
                                            @endif
                                            <td data-order="{{ mb_strtolower($t['title']) }}"><i class="fa {{ $t['icon'] }} mr-2" style="font-size:20px;width:24px;text-align:center;color:var(--admin-panel-color, #ff683a)"></i>@if ($canEdit)<a href="{{ route('cp.items.edit', $id) }}">{{ $t['title'] }}</a>@else{{ $t['title'] }}@endif</td>
                                            <td>{{ $unitText($t) }}@if ($t['unit'] === 'kg')<div class="small text-muted">{{ trans('lang.cp_item_max_short', ['kg' => $kg($t['maxWeightKg'])]) }}</div>@endif</td>
                                            <td class="cp-item-prices">
                                                @foreach ($regions as $rid => $rg)
                                                    @if (isset($t['priceLimits'][$rid]))
                                                        @php
                                                            $l = $t['priceLimits'][$rid]; $shown++; $cur = $rg['currency'] ?? '';
                                                            $min = $l['min'] !== null ? Carpool::amount($l['min'], $cur) : null; $max = $l['max'] !== null ? Carpool::amount($l['max'], $cur) : null;
                                                            $txt = $min !== null && $max !== null ? trans('lang.cp_item_price_between', ['min' => $min, 'max' => $max, 'unit' => $per])
                                                                : ($min !== null ? trans('lang.cp_item_price_from', ['min' => $min, 'unit' => $per]) : trans('lang.cp_item_price_upto', ['max' => $max, 'unit' => $per]));
                                                        @endphp
                                                        <div><strong>{{ $rg['name'] ?? $rid }}</strong>: {{ $txt }}</div>
                                                    @endif
                                                @endforeach
                                                @if (!$shown)<span class="text-muted">{{ trans('lang.cp_item_no_limit') }}</span>@endif
                                            </td>
                                            <td data-order="{{ $t['order'] }}">{{ $t['order'] }}</td>
                                            <td data-order="{{ $t['publish'] ? 1 : 0 }}">
                                                <label class="switch"><input type="checkbox" class="cp-item-switch" name="isSwitch" data-url="{{ route('cp.items.toggle', $id) }}" {{ $t['publish'] ? 'checked' : '' }} {{ $canEdit ? '' : 'disabled' }}><span class="slider round"></span></label>
                                            </td>
                                            @if ($canEdit)
                                            <td><span class="action-btn">
                                                <a href="{{ route('cp.items.edit', $id) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                                <a href="javascript:void(0)" class="delete-btn cp-item-delete" data-url="{{ route('cp.items.delete', $id) }}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>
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
        {{-- the forms the icons and "All" submit --}}
        <form method="POST" action="" id="cp_item_delete_one" class="d-none">@csrf</form>
        <form method="POST" action="{{ route('cp.items.deleteMany') }}" id="cp_item_delete_many" class="d-none">@csrf</form>
    </div>
</div>
@endsection
@section('scripts')
<script>
    $(function () {
        var canEdit = {{ $canEdit ? 'true' : 'false' }};
        var table = $('#cp_items').DataTable({
            order: [[canEdit ? 4 : 3, 'asc']],
            columnDefs: [{ orderable: false, targets: canEdit ? [0, 3, 6] : [2] }],
            language: datatableLang,
            responsive: true
        });
        table.on('search.dt', function () { $('#cp_items_count').text(table.rows({ search: 'applied' }).count()); });
        $('[data-toggle="tooltip"]').tooltip();
        // the status switch: active / not offered at once, no reload; put back if it fails
        $(document).on('change', '#cp_items .cp-item-switch', function () {
            var box = this, on = box.checked;
            $.ajax({ url: $(box).data('url'), method: 'POST', dataType: 'json', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, data: { publish: on ? 1 : 0 } })
                .fail(function () { box.checked = !on; alert({!! json_encode(trans('lang.cp_read_error')) !!}); });
        });
        $(document).on('click', '#cp_items .cp-item-delete', function () {
            if (confirm({!! json_encode(trans('lang.cp_item_delete_confirm')) !!})) {
                $('#cp_item_delete_one').attr('action', $(this).data('url')).trigger('submit');
            }
        });
        $('#is_active').on('click', function () { $('#cp_items .is_open').prop('checked', $(this).prop('checked')); });
        $('#deleteAll').on('click', function () {
            var ticked = $('#cp_items .is_open:checked');
            if (!ticked.length) { alert({!! json_encode(trans('lang.select_delete_alert')) !!}); return; }
            if (!confirm({!! json_encode(trans('lang.selected_delete_alert')) !!})) { return; }
            var form = $('#cp_item_delete_many');
            ticked.each(function () { $('<input type="hidden" name="ids[]">').val($(this).attr('dataId')).appendTo(form); });
            form.trigger('submit');
        });
    });
</script>
@endsection
