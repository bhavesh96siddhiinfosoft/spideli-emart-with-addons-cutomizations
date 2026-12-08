{{-- Real Estate: a short list of properties (on an agency or an owner page). Needs $properties, $types. --}}
@php
    use App\Helpers\RealEstate;
    $rePermsMini = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="table-responsive">
    <table class="table table-bordered mb-0">
        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_type') }}</th><th>{{ trans('lang.re_purpose') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
        <tbody>
        @forelse ($properties as $p)
            @php $st = $p['status'] ?? 'draft'; @endphp
            <tr>
                <td>@if (in_array('re.properties', $rePermsMini))<a href="{{ route('re.properties.show', $p['id']) }}">{{ $p['title'] ?? $p['id'] }}</a>@else{{ $p['title'] ?? $p['id'] }}@endif
                    <div class="text-muted small">{{ $p['city'] ?? '' }}</div></td>
                <td>{{ RealEstate::typeName($types[$p['typeId'] ?? ''] ?? null) }}</td>
                <td>{{ in_array($p['purpose'] ?? '', RealEstate::PURPOSES, true) ? trans('lang.re_purpose_' . $p['purpose']) : '' }}</td>
                <td><span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_status_' . $st) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-muted">{{ trans('lang.re_no_properties') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
