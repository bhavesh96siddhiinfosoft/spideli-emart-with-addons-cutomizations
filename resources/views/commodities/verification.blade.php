@extends('layouts.app')
{{-- Commodities > Document Verification (C1; user, 16 Dec): the customers who sent their Commodities documents (Document
     Management, type "Commodities customer"): to check, refused (waiting for the customer to send again), approved; how many
     documents each has sent / approved / refused; "Verify" opens the document review page (approving every document lets the
     customer post and show interest). --}}
@section('content')
@php
    use App\Helpers\Commodities as C;
    $perms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canReview = in_array('documents.list', $perms, true);
    $cls = ['pending' => 'warning', 'refused' => 'danger', 'approved' => 'success'];
@endphp
<div class="page-wrapper">
    @include('commodities._top', ['pageTitle' => trans('lang.com_doc_verification')])
    <div class="container-fluid">
        <form method="GET" action="{{ route('com.verification') }}" id="com_ver_filter" class="admin-top-section">
            <div class="row"><div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between flex-wrap" style="gap:10px">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><i class="ri-shield-user-fill" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i></span>
                        <h3 class="mb-0">{{ trans('lang.com_doc_verification') }}</h3>
                        <span class="counter ml-3 total_count" id="com_ver_count">{{ count($rows) }}</span>
                    </div>
                    <div class="d-flex top-title-right align-self-center">
                        <div class="select-box pl-3"><select name="state" class="form-control" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                            <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                            <option value="pending" {{ $f === 'pending' ? 'selected' : '' }}>{{ trans('lang.com_ver_pending') }}</option>
                            <option value="approved" {{ $f === 'approved' ? 'selected' : '' }}>{{ trans('lang.com_ver_approved') }}</option>
                        </select></div>
                    </div>
                </div>
            </div></div>
        </form>
        <div class="table-list">
            <div class="card border">
                <div class="card-header border-0">
                    <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.com_doc_verification') }}</h3>
                    <p class="mb-0 text-dark-2">{{ trans('lang.com_ver_help') }}</p>
                    @if (!$types)<div class="alert alert-info mt-2 mb-0" id="com_ver_no_types">{{ trans('lang.com_ver_no_types') }} @if (in_array('documents.create', $perms, true))<a href="{{ route('documents.create') }}">{{ trans('lang.com_ver_add_types') }}</a>@endif</div>@endif
                </div>
                <div class="card-body">
                    <div class="table-responsive m-t-10">
                        <table class="display nowrap table table-hover table-striped table-bordered event-datatable" width="100%" id="com_ver" data-empty="{{ trans('lang.com_nobody_waiting') }}">
                            <thead><tr><th>{{ trans('lang.com_customer') }}</th><th>{{ trans('lang.email') }}</th><th>{{ trans('lang.com_phone') }}</th>
                                <th>{{ trans('lang.com_ver_docs') }}</th><th>{{ trans('lang.status') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rows as $uid => $u)
                                <tr id="ver_{{ $uid }}">
                                    <td>{{ C::personName($u) }}</td>
                                    <td>{{ $u['email'] ?? '' }}</td>
                                    <td>{{ trim((string)($u['countryCode'] ?? '') . ' ' . (string)($u['phoneNumber'] ?? '')) }}</td>
                                    <td data-order="{{ $u['docs']['approved'] }}">{{ trans('lang.com_ver_docs_line', ['approved' => $u['docs']['approved'], 'total' => count($types), 'sent' => $u['docs']['uploaded'], 'refused' => $u['docs']['rejected']]) }}</td>
                                    <td data-order="{{ ['pending' => 0, 'refused' => 1, 'approved' => 2][$u['state']] }}"><span class="badge badge-{{ $cls[$u['state']] }}">{{ trans('lang.com_ver_' . $u['state']) }}</span></td>
                                    <td>@if ($canReview)<a class="btn btn-sm btn-primary" href="{{ route('documents.review', ['commodities', $uid]) }}" id="verify_{{ $uid }}"><i class="mdi mdi-shield-check"></i> {{ trans('lang.com_ver_verify') }}</a>@endif</td>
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
@endsection
