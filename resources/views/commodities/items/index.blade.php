@extends('layouts.app')
{{-- Commodities > Items (the operator's screen, C8): every offer ("Available") and need ("Needs"), product or service, with its
     code, owner, status and interests; filters by status, section, kind and the date posted (the date range picker, user 16 Dec). Open one to check it, see the interests, make a deal. --}}
@section('content')
@php
    use App\Helpers\Commodities as C;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('com.items.edit', $perms, true);
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_items')])
    <div class="container-fluid">
        {{-- the list frame with the filters on the right, as the Drivers list (user, 16 Dec: the date range picker) --}}
        <form method="GET" action="{{ route('com.items') }}" id="com_filter" class="admin-top-section">
            <div class="row"><div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between flex-wrap" style="gap:10px">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><i class="ri-store-3-fill" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i></span>
                        <h3 class="mb-0">{{ trans('lang.com_items') }}</h3>
                        <span class="counter ml-3 total_count" id="com_items_count">{{ count($rows) }}</span>
                    </div>
                    <div class="d-flex top-title-right align-self-center flex-wrap" style="gap:6px">
                        <div class="select-box pl-3"><select name="status" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            @foreach (C::STATUSES as $s)<option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.com_status_' . $s) }}</option>@endforeach
                        </select></div>
                        <div class="select-box pl-3"><select name="section" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.com_section') }}">
                            <option value="">{{ trans('lang.com_section') }}: {{ trans('lang.all') }}</option>
                            @foreach (C::SECTIONS as $s)<option value="{{ $s }}" {{ $f['section'] === $s ? 'selected' : '' }}>{{ trans('lang.com_section_' . $s) }}</option>@endforeach
                        </select></div>
                        <div class="select-box pl-3"><select name="kind" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.com_kind') }}">
                            <option value="">{{ trans('lang.com_kind') }}: {{ trans('lang.all') }}</option>
                            @foreach (C::KINDS as $k)<option value="{{ $k }}" {{ $f['kind'] === $k ? 'selected' : '' }}>{{ trans('lang.com_kind_' . $k) }}</option>@endforeach
                        </select></div>
                        @include('commodities._daterange', ['form' => 'com_filter', 'from' => $f['from'], 'to' => $f['to'], 'clearable' => true])
                    </div>
                </div>
            </div></div>
        </form>
        <div class="table-list">
        <div class="card border">
            <div class="card-header d-flex justify-content-between align-items-start flex-wrap border-0" style="gap:10px">
                <div class="card-header-title">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_items') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.com_items_help') }}@if ($f['from'] !== '') <span class="badge badge-light ml-1" id="com_range_note">{{ trans('lang.com_posted') }}: {{ $f['from'] === $f['to'] ? $f['from'] : trans('lang.com_rep_period', ['from' => $f['from'], 'to' => $f['to']]) }}</span>@endif</p>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive m-t-10">
                    <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_items" data-empty="{{ trans('lang.com_no_items') }}">
                        <thead><tr>@if ($canEdit)<th class="delete-all no-sort"><input type="checkbox" id="is_active"><label class="col-3 control-label" for="is_active"><a id="deleteAll" class="do_not_delete" href="javascript:void(0)"><i class="fa fa-trash"></i> {{ trans('lang.all') }}</a></label></th>@endif<th class="no-sort">{{ trans('lang.actions') }}</th><th>{{ trans('lang.com_code') }}</th><th>{{ trans('lang.com_title') }}</th><th>{{ trans('lang.com_section') }}</th>
                            <th>{{ trans('lang.com_quantity') }}</th><th>{{ trans('lang.com_owner') }}</th><th>{{ trans('lang.com_region') }}</th><th>{{ trans('lang.com_interests') }}</th><th>{{ trans('lang.com_posted') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $id => $r)
                            @php $st = C::state($r); @endphp
                            <tr id="item_{{ $id }}">
                                @if ($canEdit)<td class="delete-all"><input type="checkbox" id="is_open_{{ $id }}" class="is_open" dataId="{{ $id }}"><label class="col-3 control-label" for="is_open_{{ $id }}"></label></td>@endif
                                <td><span class="action-btn"><a href="{{ route('com.items.show', $id) }}" data-toggle="tooltip" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>
                                    @if ($canEdit)<a href="javascript:void(0)" class="delete-btn com-delete" data-url="{{ route('com.items.delete', $id) }}" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a>@endif</span></td>
                                <td><a href="{{ route('com.items.show', $id) }}" class="font-semibold">{{ $r['code'] ?? '' }}</a></td>
                                <td style="white-space:normal">{{ $r['title'] ?? '' }}@if (($r['kind'] ?? '') !== 'service' && !empty($r['productName']))<div class="small text-muted">{{ $r['productName'] }}</div>@endif</td>
                                <td>{{ trans('lang.com_section_' . (in_array($r['section'] ?? '', C::SECTIONS, true) ? $r['section'] : 'available')) }}<div class="small text-muted">{{ trans('lang.com_kind_' . (in_array($r['kind'] ?? '', C::KINDS, true) ? $r['kind'] : 'product')) }}</div></td>
                                <td>@if (is_numeric($r['quantity'] ?? null)){{ rtrim(rtrim(number_format((float)$r['quantity'], 2, '.', ''), '0'), '.') }} {{ $r['unit'] ?? '' }}@endif</td>
                                <td>{{ C::personName($users[$r['ownerId'] ?? ''] ?? null) }}</td>
                                <td>{{ $regions[$r['regionId'] ?? ''] ?? '' }}@if (!empty($r['city']))<div class="small text-muted">{{ $r['city'] }}</div>@endif</td>
                                <td>{{ (int)($r['interestCount'] ?? 0) }}</td>
                                <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ C::display($r['createdAt'] ?? null) }}</td>
                                <td><span class="badge {{ C::badge($st) }}">{{ trans('lang.com_status_' . $st) }}</span></td>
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
<form method="POST" action="" id="com_delete_one" class="d-none">@csrf</form>
<form method="POST" action="{{ route('com.items.deleteMany') }}" id="com_delete_many" class="d-none">@csrf</form>
@endsection
@section('scripts')
@include('events._datatable')
@stack('com_scripts')
<script>
    $(document).on('click', '.com-delete', function () {
        if (confirm({!! json_encode(trans('lang.com_delete_item_confirm')) !!})) { $('#com_delete_one').attr('action', $(this).data('url')).trigger('submit'); }
    });
    $(document).on('click', '#is_active', function () { $('#com_items .is_open').prop('checked', $(this).prop('checked')); });
    $(document).on('click', '#deleteAll', function (e) {
        e.preventDefault();
        var ticked = $('#com_items .is_open:checked');
        if (!ticked.length) { alert({!! json_encode(trans('lang.select_delete_alert')) !!}); return; }
        if (!confirm({!! json_encode(trans('lang.com_delete_item_confirm')) !!})) { return; }
        var form = $('#com_delete_many');
        ticked.each(function () { $('<input type="hidden" name="ids[]">').val($(this).attr('dataId')).appendTo(form); });
        form.trigger('submit');
    });
</script>
@endsection
