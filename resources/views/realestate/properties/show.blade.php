@extends('layouts.app')
{{-- Real Estate > Properties > one property: everything the owner / agency entered, the private proof of ownership, who
     lists it, the admin's review (Publish / Refuse / Archive / back to review) and the clients' requests. --}}
@section('content')
@php
    use App\Helpers\RealEstate;
    $rePerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
    $canEdit = in_array('re.properties.edit', $rePerms);
    $st = $p['status'] ?? 'draft';
    $cur = $p['currency'] ?? '';
    $photos = array_values(array_filter(is_array($p['photos'] ?? null) ? $p['photos'] : [], 'is_string'));
    $lat = is_numeric($p['location']['latitude'] ?? null) ? (float)$p['location']['latitude'] : null;
    $lng = is_numeric($p['location']['longitude'] ?? null) ? (float)$p['location']['longitude'] : null;
    $hasMap = $lat !== null && $lng !== null && !($lat == 0 && $lng == 0);
    $features = is_array($p['features'] ?? null) ? $p['features'] : [];
    $featureLabels = ['area' => 're_area', 'landArea' => 're_land_area', 'bedrooms' => 're_bedrooms', 'bathrooms' => 're_bathrooms',
        'floors' => 're_floors', 'furnished' => 're_furnished', 'parking' => 're_parking', 'water' => 're_water', 'electricity' => 're_electricity'];
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_property_details') . ' - ' . ($p['title'] ?? ''), 'crumbs' => [trans('lang.re_property_plural') => route('re.properties')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card border">
                    <div class="card-header">
                        <h3 class="text-dark-2 mb-0 h4">{{ $p['title'] ?? '' }} <span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_status_' . $st) }}</span>
                            @if (!empty($p['featured']))<span class="badge badge-info">{{ trans('lang.re_featured') }}</span>@endif</h3>
                    </div>
                    <div class="card-body">
                        @if ($photos)
                            <div class="re-gallery d-flex flex-wrap mb-3">
                                @foreach ($photos as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt=""></a>@endforeach
                            </div>
                        @endif
                        <ul class="list-unstyled re-info-list">
                            <li class="d-flex"><label>{{ trans('lang.re_type') }}</label><span>{{ RealEstate::typeName($type) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_purpose') }}</label><span>{{ in_array($p['purpose'] ?? '', RealEstate::PURPOSES, true) ? trans('lang.re_purpose_' . $p['purpose']) : '' }}</span></li>
                            @if (in_array($p['purpose'] ?? '', ['rent', 'both'], true))
                                <li class="d-flex"><label>{{ trans('lang.re_rent') }}</label><span>{{ RealEstate::amount($p['rent']['amount'] ?? null, $cur) }} {{ trans('lang.re_per_month') }}
                                    @if (!empty($p['rent']['charges']))<br>{{ trans('lang.re_charges') }}: {{ RealEstate::amount($p['rent']['charges'], $cur) }}@endif
                                    @if (!empty($p['rent']['depositMonths']))<br>{{ trans('lang.re_deposit_months', ['n' => (int)$p['rent']['depositMonths']]) }}@endif</span></li>
                            @endif
                            @if (in_array($p['purpose'] ?? '', ['sale', 'both'], true))
                                <li class="d-flex"><label>{{ trans('lang.re_sale_price') }}</label><span>{{ !empty($p['sale']['onRequest']) ? trans('lang.re_price_on_request') : RealEstate::amount($p['sale']['price'] ?? null, $cur) }}</span></li>
                            @endif
                            <li class="d-flex"><label>{{ trans('lang.address') }}</label><span><span class="re-address" data-address="{{ json_encode(is_array($p['address'] ?? null) ? $p['address'] : ['address' => (string)($p['address'] ?? '')]) }}"></span>
                                <br>{{ trim(($p['district'] ?? '') . (!empty($p['district']) && !empty($p['city']) ? ', ' : '') . ($p['city'] ?? '')) }}
                                @if ($hasMap)<br><a href="{{ 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng }}" target="_blank" rel="noopener"><i class="mdi mdi-map-marker"></i> {{ trans('lang.re_on_map') }}</a>@endif</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_region') }}</label><span>{{ $regionName }}</span></li>
                            @foreach ($featureLabels as $k => $label)
                                @if (array_key_exists($k, $features) && is_scalar($features[$k]) && $features[$k] !== '')
                                    <li class="d-flex"><label>{{ trans('lang.' . $label) }}</label><span>{{ is_bool($features[$k]) ? ($features[$k] ? trans('lang.yes') : trans('lang.no')) : $features[$k] . (in_array($k, ['area', 'landArea'], true) ? ' m²' : '') }}</span></li>
                                @endif
                            @endforeach
                            @if (!empty($features['other']))<li class="d-flex"><label>{{ trans('lang.re_other_features') }}</label><span>{{ is_array($features['other']) ? implode(', ', array_filter($features['other'], 'is_string')) : $features['other'] }}</span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.re_available_from') }}</label><span>{{ ($p['availableFrom'] ?? null) instanceof DateTimeInterface ? $p['availableFrom']->format('d M Y') : '' }}</span></li>
                            @if (!empty($p['videoUrl']) && preg_match('#^https://#i', $p['videoUrl']))<li class="d-flex"><label>{{ trans('lang.re_video') }}</label><span><a href="{{ $p['videoUrl'] }}" target="_blank" rel="noopener">{{ $p['videoUrl'] }}</a></span></li>@endif
                            <li class="d-flex"><label>{{ trans('lang.description') }}</label><span style="white-space:pre-line">{{ $p['description'] ?? '' }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_created') }}</label><span>{{ RealEstate::display($p['createdAt'] ?? null) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_published_at') }}</label><span>{{ RealEstate::display($p['publishedAt'] ?? null) }}</span></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_review') }}</h3></div>
                    <div class="card-body">
                        <p><span class="badge {{ RealEstate::badge($st) }}" style="font-size:14px">{{ trans('lang.re_status_' . $st) }}</span>
                            @if (!empty($p['review']['by']))<span class="text-muted small ml-2">{{ $p['review']['by'] }} · {{ RealEstate::display($p['review']['at'] ?? null) }}</span>@endif</p>
                        @if ($st === 'refused' && !empty($p['refusedReason']))<p class="text-danger">{{ $p['refusedReason'] }}</p>@endif
                        @if ($blocker !== '' && in_array($st, ['pending', 'refused', 'archived', 'draft'], true))<div class="alert alert-warning">{{ $blocker }}</div>@endif
                        @if ($canEdit)
                            @if ($st !== 'published')
                                <form method="POST" action="{{ route('re.properties.review', $p['id']) }}" class="d-inline">
                                    @csrf<input type="hidden" name="action" value="publish">
                                    <button type="submit" class="btn btn-success mb-1" {{ $blocker === '' ? '' : 'disabled' }}><i class="mdi mdi-check"></i> {{ trans('lang.re_publish') }}</button>
                                </form>
                            @endif
                            @if ($st !== 'refused')
                                <form method="POST" action="{{ route('re.properties.review', $p['id']) }}" class="d-inline re-refuse-form">
                                    @csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-danger mb-1"><i class="mdi mdi-close"></i> {{ trans('lang.re_refuse') }}</button>
                                </form>
                            @endif
                            @if ($st !== 'archived')
                                <form method="POST" action="{{ route('re.properties.review', $p['id']) }}" class="d-inline re-confirm-form" data-confirm="{{ trans('lang.re_archive_confirm') }}">
                                    @csrf<input type="hidden" name="action" value="archive">
                                    <button type="submit" class="btn btn-default mb-1"><i class="mdi mdi-archive"></i> {{ trans('lang.re_archive') }}</button>
                                </form>
                            @endif
                            @if ($st !== 'pending')
                                <form method="POST" action="{{ route('re.properties.review', $p['id']) }}" class="d-inline">
                                    @csrf<input type="hidden" name="action" value="pending">
                                    <button type="submit" class="btn btn-default mb-1"><i class="mdi mdi-undo"></i> {{ trans('lang.re_back_to_review') }}</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_ownership_proof') }}</h3></div>
                    <div class="card-body">
                        @if (!empty($ownership['url']))
                            <p class="mb-1">{{ $ownership['type'] ?? '' }}</p>
                            <a href="{{ $ownership['url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-file-document"></i> {{ trans('lang.re_open') }}</a>
                            <p class="text-muted small mt-2 mb-0">{{ trans('lang.re_ownership_private') }}</p>
                        @else
                            <p class="text-danger mb-0">{{ trans('lang.re_block_no_proof') }}</p>
                        @endif
                    </div>
                </div>
                <div class="card border">
                    <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_listed_by') }}</h3></div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0">
                            <li class="d-flex"><label>{{ trans('lang.re_managed_by') }}</label><span>{{ ($p['managedBy'] ?? '') === 'agency' ? trans('lang.re_agency') : trans('lang.re_owner') }}
                                @if (!empty($p['mandateId']) && preg_match(App\Helpers\RealEstate::ID, (string)$p['mandateId']))<a href="{{ route('re.mandates.show', $p['mandateId']) }}" class="small ml-2" id="re_property_mandate">{{ trans('lang.re_mandate_view') }}</a>@endif</span></li>
                            @if (!empty($p['ownerId']))
                                <li class="d-flex"><label>{{ trans('lang.re_owner') }}</label><span>
                                    @if ($owner)@php $owSt = RealEstate::ownerApproved($owner) ? 'approved' : 'pending'; @endphp<a href="{{ route('owners.view', $owner['id']) }}">{{ RealEstate::personName($owner) }}</a> <span class="badge {{ RealEstate::badge($owSt) }}">{{ trans('lang.re_review_' . $owSt) }}</span>@if (($owner['active'] ?? true) === false) <span class="badge badge-secondary">{{ trans('lang.re_switched_off') }}</span>@endif
                                    @else<span class="text-danger">{{ trans('lang.re_block_owner_missing') }}</span>@endif</span></li>
                            @endif
                            @if (!empty($p['agencyId']))
                                <li class="d-flex"><label>{{ trans('lang.re_agency') }}</label><span>
                                    @if ($agency)<a href="{{ route('re.agencies.show', $agency['id']) }}">{{ $agency['name'] ?? $agency['id'] }}</a> <span class="badge {{ RealEstate::badge($agency['verification']['status'] ?? 'pending') }}">{{ trans('lang.re_review_' . ($agency['verification']['status'] ?? 'pending')) }}</span>
                                    @else<span class="text-danger">{{ trans('lang.re_block_agency_missing') }}</span>@endif</span></li>
                            @endif
                            @if (!empty($p['agentId']))
                                <li class="d-flex"><label>{{ trans('lang.re_agent') }}</label><span>{{ \App\Http\Controllers\RealEstateController::personName($users[$p['agentId']] ?? null) }}</span></li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border">
            <div class="card-header"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.re_request_plural') }}</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead><tr><th>{{ trans('lang.re_kind') }}</th><th>{{ trans('lang.re_client') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_sent_on') }}</th></tr></thead>
                        <tbody>
                        @forelse ($requests as $r)
                            @php $rs = $r['status'] ?? 'new'; @endphp
                            <tr>
                                <td>@if (in_array('re.requests', $rePerms))<a href="{{ route('re.requests.show', $r['id']) }}">{{ trans('lang.re_kind_' . ($r['kind'] ?? 'visit')) }}</a>@else{{ trans('lang.re_kind_' . ($r['kind'] ?? 'visit')) }}@endif</td>
                                <td>{{ \App\Http\Controllers\RealEstateController::personName($users[$r['clientId'] ?? ''] ?? null) }}</td>
                                <td><span class="badge {{ RealEstate::badge($rs) }}">{{ trans('lang.re_req_' . $rs) }}</span></td>
                                <td>{{ RealEstate::display($r['createdAt'] ?? null) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ trans('lang.re_no_requests') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate._upload')
<script type="text/javascript">
    $(function () {
        $('.re-address').each(function () {
            var a = {};
            try { a = JSON.parse($(this).attr('data-address') || '{}'); } catch (e) {}
            $(this).text(typeof spideliFormatAddress === 'function' ? spideliFormatAddress(a) : '');
        });
    });
</script>
@endsection
