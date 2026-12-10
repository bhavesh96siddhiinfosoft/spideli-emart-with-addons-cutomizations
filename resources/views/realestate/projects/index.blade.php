@extends('layouts.app')
{{-- Real Estate > Projects (RE6, R12; D33-D36): the construction projects the agencies and owners follow, with the owner's
     acceptance, the progress, budget and spending, the pre-sale units, and whether spideli.com shows the project. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    use App\Helpers\RealEstateProject as P;
    $sb = ['active' => 'badge-success', 'completed' => 'badge-primary', 'cancelled' => 'badge-secondary'];
    $ob = ['pending' => 'badge-warning', 'accepted' => 'badge-success', 'refused' => 'badge-danger'];
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_prj_plural')])
    <div class="container-fluid">
        <div class="card border">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.re_prj_plural') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.re_prj_help') }}</p>
                <form method="GET" action="{{ route('re.projects') }}" class="form-inline mt-3" id="re_prj_filter">
                    <select name="status" class="form-control" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (P::STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.re_prj_status_' . $s) }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="re_projects">
                        <thead><tr><th>{{ trans('lang.re_prj_project') }}</th><th>{{ trans('lang.re_managed_by') }}</th><th>{{ trans('lang.re_owner') }}</th><th>{{ trans('lang.re_prj_progress') }}</th>
                            <th>{{ trans('lang.re_prj_budget_spent') }}</th><th>{{ trans('lang.re_prj_units') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $p)
                            @php
                                $st = P::state($p); $os = P::ownerState($p); $cur = (string)($p['currency'] ?? ''); $u = $units[$p['id']] ?? [];
                                $a = $agencies[$p['agencyId'] ?? ''] ?? null; $o = $people[$p['ownerId'] ?? ''] ?? null;
                            @endphp
                            <tr id="prj_{{ $p['id'] }}">
                                <td><a href="{{ route('re.projects.show', $p['id']) }}">{{ $p['title'] ?? '' }}</a><div class="small text-muted">{{ $p['city'] ?? '' }}</div></td>
                                <td>{{ $a ? ($a['name'] ?? '') . ' (' . trans('lang.re_agency') . ')' : ($o ? RealEstate::personName($o) . ' (' . trans('lang.re_owner') . ')' : '') }}</td>
                                <td>@if ($o){{ RealEstate::personName($o) }}@if ($os !== '')<div><span class="badge {{ $ob[$os] }}">{{ trans('lang.re_prj_owner_' . $os) }}</span></div>@endif @else<span class="text-muted">{{ trans('lang.re_prj_no_owner') }}</span>@endif</td>
                                <td>{{ (int)($p['progress'] ?? 0) }} %@if (!empty($p['expectedEnd']))<div class="small text-muted">{{ trans('lang.re_prj_expected', ['date' => $p['expectedEnd']]) }}</div>@endif</td>
                                <td>@if (is_numeric($p['budget'] ?? null)){{ RealEstate::amount($p['budget'], $cur) }}@else<span class="text-muted">-</span>@endif<div class="small text-muted">{{ trans('lang.re_prj_spent', ['amount' => RealEstate::amount($spent[$p['id']] ?? 0, $cur)]) }}</div></td>
                                <td class="small">@foreach (P::UNIT_STATUSES as $us)@if (!empty($u[$us]))<div>{{ $u[$us] }} {{ trans('lang.re_prj_unit_' . $us) }}</div>@endif @endforeach</td>
                                <td><span class="badge {{ $sb[$st] }}">{{ trans('lang.re_prj_status_' . $st) }}</span>
                                    @if (!empty($p['hidden']))<div><span class="badge badge-danger">{{ trans('lang.re_prj_hidden') }}</span></div>@elseif (P::isPublic($p))<div class="small text-success">{{ trans('lang.re_prj_on_site') }}</div>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">{{ trans('lang.re_prj_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
