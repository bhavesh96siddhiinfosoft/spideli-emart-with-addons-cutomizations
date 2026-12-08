{{-- Real Estate: the documents of an agency or a property owner against the list the region asks for, with Approve,
     Refuse (a reason) and Upload (for them). Needs $asked [{key,name,required}], $docs (documents map), $route (the
     route name taking [id, key]), $id, $canEdit. --}}
@php
    use App\Helpers\RealEstate;
    $docs = is_array($docs ?? null) ? $docs : [];
    $rows = $asked;
    foreach ($docs as $k => $d) {
        if (!in_array($k, array_column($asked, 'key'), true) && is_array($d)) {
            $rows[] = ['key' => $k, 'name' => $d['name'] ?? $k, 'required' => false, 'extra' => true];
        }
    }
@endphp
<div class="table-responsive">
    <table class="table table-bordered mb-0">
        <thead>
            <tr>
                <th>{{ trans('lang.re_document') }}</th>
                <th>{{ trans('lang.re_file') }}</th>
                <th>{{ trans('lang.status') }}</th>
                @if ($canEdit)<th>{{ trans('lang.actions') }}</th>@endif
            </tr>
        </thead>
        <tbody>
        @forelse ($rows as $a)
            @php
                $d = is_array($docs[$a['key']] ?? null) ? $docs[$a['key']] : null;
                $st = $d && !empty($d['url']) ? (string)($d['status'] ?? 'pending') : 'missing';
            @endphp
            <tr>
                <td>
                    <span class="font-semibold">{{ $a['name'] }}</span>
                    @if (!empty($a['required']))<span class="badge badge-light ml-1">{{ trans('lang.re_required') }}</span>@endif
                    @if (!empty($a['extra']))<div class="text-muted small">{{ trans('lang.re_doc_not_asked') }}</div>@endif
                </td>
                <td>
                    @if ($d && !empty($d['url']))
                        <a href="{{ $d['url'] }}" target="_blank" rel="noopener">{{ trans('lang.re_open') }}</a>
                        @if (!empty($d['uploadedAt']))<div class="text-muted small">{{ RealEstate::display($d['uploadedAt']) }}</div>@endif
                    @else
                        <span class="text-muted">{{ trans('lang.re_not_sent') }}</span>
                    @endif
                </td>
                <td>
                    <span class="badge {{ RealEstate::badge($st) }}">{{ trans('lang.re_doc_' . $st) }}</span>
                    @if ($st === 'refused' && !empty($d['reason']))<div class="text-danger small re-reason">{{ $d['reason'] }}</div>@endif
                </td>
                @if ($canEdit)
                <td style="min-width:260px">
                    @if ($st !== 'missing' && $st !== 'approved')
                        <form method="POST" action="{{ route($route, [$id, $a['key']]) }}" class="d-inline">
                            @csrf<input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm btn-success mb-1"><i class="mdi mdi-check"></i> {{ trans('lang.re_approve') }}</button>
                        </form>
                    @endif
                    @if ($st !== 'missing' && $st !== 'refused')
                        <form method="POST" action="{{ route($route, [$id, $a['key']]) }}" class="d-inline re-refuse-form">
                            @csrf<input type="hidden" name="action" value="refuse"><input type="hidden" name="reason" value="">
                            <button type="submit" class="btn btn-sm btn-danger mb-1"><i class="mdi mdi-close"></i> {{ trans('lang.re_refuse') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route($route, [$id, $a['key']]) }}" class="re-upload-box mt-1">
                        @csrf<input type="hidden" name="action" value="upload">
                        <input type="hidden" name="url" class="re-upload-url" value="">
                        <input type="file" class="re-upload" data-kind="file" accept="application/pdf,image/jpeg,image/png,image/webp" style="max-width:190px">
                        <button type="submit" class="btn btn-sm btn-primary re-upload-submit" disabled><i class="mdi mdi-upload"></i> {{ trans('lang.re_upload') }}</button>
                        <div class="text-muted small re-upload-status"></div>
                    </form>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="4" class="text-muted">{{ trans('lang.re_no_docs_asked') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
