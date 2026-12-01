{{-- F5: one PDF document row of the event form. Needs $d (name, url) - empty for a new row. --}}
<tr class="event-upload-box event-doc-row">
    <td class="align-middle"><input type="text" class="form-control" name="doc_name[]" maxlength="120" placeholder="{{ trans('lang.event_document_name_placeholder') }}" value="{{ $d['name'] ?? '' }}"></td>
    <td class="align-middle">
        <div class="d-flex align-items-center flex-wrap">
            <label class="btn btn-outline-primary btn-sm mb-0 mr-2"><i class="mdi mdi-file-pdf mr-1"></i>{{ trans('lang.event_choose_pdf') }}
                <input type="file" class="event-upload d-none" data-kind="pdf" accept="application/pdf"></label>
            <input type="hidden" class="event-upload-url" name="doc_url[]" value="{{ $d['url'] ?? '' }}">
            <a class="event-upload-link mr-2" href="{{ $d['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" style="{{ !empty($d['url']) ? '' : 'display:none' }}"><i class="mdi mdi-open-in-new mr-1"></i>{{ trans('lang.event_open_pdf') }}</a>
            <span class="small text-muted event-doc-file-name mr-2"></span>
            <span class="small text-muted event-upload-status"></span>
        </div>
    </td>
    <td class="align-middle text-center"><button type="button" class="btn btn-sm btn-danger remove-doc" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></td>
</tr>
