@extends('layouts.app')
{{-- Real Estate > Leases (RE5, client's answers 10 Dec): the leases recorded by the agencies and owners (Store panel) and
     accepted by the tenants (website), with a mark when a rent is late or declared paid outside. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateRent as R;
    $badge = ['pending' => 'badge-warning', 'active' => 'badge-success', 'refused' => 'badge-danger', 'ended' => 'badge-secondary', 'cancelled' => 'badge-light'];
    $attention = request()->query('attention') === '1';
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_lease_plural')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_lease_plural') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.re_leases_help') }}</p>
                <form method="GET" action="{{ route('re.leases') }}" class="form-inline mt-3" id="re_leases_filter">
                    <select name="status" class="form-control mr-2 mb-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (R::LEASE_STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.re_lease_status_' . $s) }}@if (!empty($counts[$s])) ({{ $counts[$s] }})@endif</option>@endforeach
                    </select>
                    <div class="form-check mb-2 mr-2"><input type="checkbox" id="re_leases_attention" name="attention" value="1" {{ $attention ? 'checked' : '' }} onchange="this.form.submit()"><label for="re_leases_attention" class="mb-0">{{ trans('lang.re_leases_attention') }}</label></div>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="re_leases">
                        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_lease_tenant') }}</th><th>{{ trans('lang.re_managed_by') }}</th><th>{{ trans('lang.re_lease_rent') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_lease_rents') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $l)
                            @php $st = R::leaseState($l); $u = $unpaid[$l['id']] ?? []; $a = $agencies[$l['agencyId'] ?? ''] ?? null; $o = $people[$l['ownerId'] ?? ''] ?? null; @endphp
                            <tr id="lease_{{ $l['id'] }}">
                                <td><a href="{{ route('re.leases.show', $l['id']) }}">{{ $l['propertyTitle'] ?? ($l['propertyId'] ?? '') }}</a></td>
                                <td>{{ RealEstate::personName($people[$l['tenantId'] ?? ''] ?? null) ?: ($l['tenantName'] ?? '') }}</td>
                                <td>{{ $a ? ($a['name'] ?? '') : ($o ? RealEstate::personName($o) : '') }} <span class="small text-muted">({{ $a ? trans('lang.re_agency') : trans('lang.re_owner') }})</span></td>
                                <td>{{ RealEstate::amount((float)($l['rent'] ?? 0) + (float)($l['charges'] ?? 0), $l['currency'] ?? '') }}<div class="small text-muted">{{ trans('lang.re_lease_due_day', ['day' => R::dueDay($l)]) }}</div></td>
                                <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.re_lease_status_' . $st) }}</span></td>
                                <td>@if (!empty($u['late']))<span class="badge badge-danger">{{ $u['late'] }} {{ trans('lang.re_rent_status_late') }}</span>@endif
                                    @if (!empty($u['declared']))<span class="badge badge-info">{{ $u['declared'] }} {{ trans('lang.re_rent_status_declared') }}</span>@endif
                                    @if (!empty($u['owed']))<span class="badge badge-warning">{{ $u['owed'] }} {{ trans('lang.re_rent_commission_owed_badge') }}</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.re_leases_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
