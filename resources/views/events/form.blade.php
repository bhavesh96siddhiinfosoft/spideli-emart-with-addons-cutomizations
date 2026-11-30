@extends('layouts.app')
{{-- F5: Event Management > Events > create / edit. Dates are typed in the local time of the event's region. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $e = $event ?: [];
    $v = function ($k, $d = '') use ($e) { return old($k, $e[$k] ?? $d); };
    $title = $event ? trans('lang.event_edit') : trans('lang.event_create');
    $sectionId = old('sectionId', $e['sectionId'] ?? ($currentSection ?: (count($sections) === 1 ? array_key_first($sections) : '')));
    $regionId = old('regionId', $e['regionId'] ?? (count($regions) === 1 ? array_key_first($regions) : ''));
    // ticket type rows: what was posted (after an error), else the event's, else one "Classic" row
    $sold = [];
    foreach ($types as $t) { $sold[$t['id']] = $t['sold']; }
    if (old('tt_name') !== null) {
        $rows = [];
        foreach (array_values((array)old('tt_name')) as $i => $n) {
            $tid = (string)(old('tt_id')[$i] ?? '');
            $rows[] = ['id' => $tid, 'name' => $n, 'price' => old('tt_price')[$i] ?? '', 'quantity' => old('tt_quantity')[$i] ?? '',
                'isActive' => (old('tt_active')[$i] ?? '1') === '1', 'sold' => $sold[$tid] ?? 0];
        }
    } else {
        $rows = $types ?: [['id' => '', 'name' => 'Classic', 'price' => '', 'quantity' => '', 'isActive' => true, 'sold' => 0]];
    }
    if (old('doc_url') !== null) {
        $docs = [];
        foreach (array_values((array)old('doc_url')) as $i => $u) { $docs[] = ['name' => old('doc_name')[$i] ?? '', 'url' => $u]; }
    } else {
        $docs = $e['documents'] ?? [];
    }
    $c = $e['commission'] ?? null;
    $cMode = old('commission_mode', is_array($c) ? ($c['type'] ?? 'section') : 'section');
    $cValue = old('commission_value', is_array($c) ? ($c['value'] ?? '') : '');
    $checked = function ($k, $default) use ($e) { return old('_token') ? (old($k) ? 'checked' : '') : ((($e[$k] ?? $default)) ? 'checked' : ''); };
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => $title, 'tab' => 'events'])
    <div class="container-fluid">
        @if (!$sections)
            <div class="alert alert-warning">{{ trans('lang.event_no_section') }}</div>
        @endif
        <div class="card border">
            <div class="card-body">
                <form method="POST" action="{{ $event ? route('events.update', $event['id']) : route('events.store') }}" id="eventForm">
                    @csrf
                    <fieldset>
                        <legend><i class="mdi mdi-calendar-star mr-2"></i>{{ trans('lang.event_general') }}</legend>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label" for="ev_title">{{ trans('lang.event_name') }} *</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_title" name="title" maxlength="150" required value="{{ $v('title') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_section">{{ trans('lang.section') }} *</label>
                            <div class="col-7"><select class="form-control" id="ev_section" name="sectionId" required>
                                <option value="">{{ trans('lang.select') }}</option>
                                @foreach ($sections as $id => $name)<option value="{{ $id }}" {{ $sectionId === $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                            </select></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_region">{{ trans('lang.event_region') }} *</label>
                            <div class="col-7"><select class="form-control" id="ev_region" name="regionId" required>
                                <option value="">{{ trans('lang.select') }}</option>
                                @foreach ($regions as $id => $r)<option value="{{ $id }}" data-currency="{{ $r['currency'] ?? '' }}" data-tz="{{ EventTickets::timezoneFor($r['countryCode'] ?? '') }}" {{ $regionId === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>@endforeach
                            </select>
                            <div class="form-text text-muted">{{ trans('lang.event_region_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_category">{{ trans('lang.event_category') }} *</label>
                            <div class="col-7"><select class="form-control" id="ev_category" name="categoryId" required>
                                <option value="">{{ trans('lang.select') }}</option>
                                @foreach ($categories as $id => $cat)<option value="{{ $id }}" {{ $v('categoryId') === $id ? 'selected' : '' }}>{{ $cat['name'] }}</option>@endforeach
                            </select>
                            @if (!$categories)<div class="form-text text-danger">{{ trans('lang.event_category_none') }}</div>@endif</div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_organizer">{{ trans('lang.event_organizer') }} *</label>
                            <div class="col-7"><select class="form-control" id="ev_organizer" name="organizerId" required>
                                <option value="">{{ trans('lang.select') }}</option>
                                @foreach ($organizers as $id => $o)<option value="{{ $id }}" {{ $v('organizerId') === $id ? 'selected' : '' }}>{{ $o['name'] }}</option>@endforeach
                            </select>
                            @if (!$organizers)<div class="form-text text-danger">{{ trans('lang.event_organizer_none') }}</div>@endif</div>
                        </div>
                        <div class="form-group row width-100 event-upload-box">
                            <label class="col-3 control-label">{{ trans('lang.image') }} *</label>
                            <div class="col-7">
                                <input type="file" class="event-upload" data-kind="image" accept="image/*">
                                <input type="hidden" class="event-upload-url" name="image" value="{{ $v('image') }}">
                                <div class="mt-2"><img class="event-upload-preview rounded" src="{{ $v('image') }}" alt="" style="max-width:220px;{{ $v('image') ? '' : 'display:none' }}"></div>
                                <div class="form-text text-muted event-upload-status"></div>
                            </div>
                        </div>
                        <div class="form-check width-50">
                            <input type="checkbox" class="form-check-inline" id="ev_published" name="isPublished" value="1" {{ $checked('isPublished', false) }}>
                            <label class="col-8 control-label" for="ev_published">{{ trans('lang.event_published_label') }}</label>
                        </div>
                        <div class="form-check width-50">
                            <input type="checkbox" class="form-check-inline" id="ev_featured" name="isFeatured" value="1" {{ $checked('isFeatured', false) }}>
                            <label class="col-8 control-label" for="ev_featured">{{ trans('lang.event_featured_label') }}</label>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend><i class="mdi mdi-map-marker mr-2"></i>{{ trans('lang.event_date_venue') }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_start">{{ trans('lang.event_start') }} *</label>
                            <div class="col-7"><input type="datetime-local" class="form-control" id="ev_start" name="startAt" required value="{{ old('startAt', EventTickets::localInput($e['startAt'] ?? null, $tz)) }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_end">{{ trans('lang.event_end') }}</label>
                            <div class="col-7"><input type="datetime-local" class="form-control" id="ev_end" name="endAt" value="{{ old('endAt', EventTickets::localInput($e['endAt'] ?? null, $tz)) }}"></div>
                        </div>
                        <div class="form-group row width-100"><div class="col-12 form-text text-muted">{{ trans('lang.event_time_help') }} <strong id="ev_tz_label"></strong></div></div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_venue">{{ trans('lang.event_venue') }} *</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_venue" name="venueName" maxlength="150" required value="{{ $v('venueName') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_address">{{ trans('lang.address') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_address" name="venueAddress" maxlength="300" value="{{ $v('venueAddress') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_lat">{{ trans('lang.event_latitude') }}</label>
                            <div class="col-7"><input type="number" step="any" min="-90" max="90" class="form-control" id="ev_lat" name="latitude" value="{{ $v('latitude') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_lng">{{ trans('lang.event_longitude') }}</label>
                            <div class="col-7"><input type="number" step="any" min="-180" max="180" class="form-control" id="ev_lng" name="longitude" value="{{ $v('longitude') }}"></div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label" for="ev_access">{{ trans('lang.event_access') }}</label>
                            <div class="col-7"><textarea class="form-control" id="ev_access" name="accessInfo" rows="3" maxlength="5000">{{ $v('accessInfo') }}</textarea></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend><i class="mdi mdi-ticket mr-2"></i>{{ trans('lang.event_ticket_types') }}</legend>
                        <p class="text-muted">{{ trans('lang.event_ticket_types_help') }}</p>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="ticketTypeTable">
                                <thead><tr><th>{{ trans('lang.event_ticket_type') }} *</th><th>{{ trans('lang.price') }} (<span class="ev-currency"></span>) *</th><th>{{ trans('lang.event_quantity') }} *</th><th>{{ trans('lang.event_sold') }}</th><th>{{ trans('lang.event_on_sale') }}</th><th></th></tr></thead>
                                <tbody>
                                @foreach ($rows as $t)
                                    <tr class="ticket-type-row">
                                        <td><input type="hidden" name="tt_id[]" value="{{ $t['id'] }}"><input type="text" class="form-control" name="tt_name[]" maxlength="60" required value="{{ $t['name'] }}"></td>
                                        <td><input type="number" class="form-control" name="tt_price[]" min="0" step="any" required value="{{ $t['price'] }}"></td>
                                        <td><input type="number" class="form-control" name="tt_quantity[]" min="{{ max(1, (int)$t['sold']) }}" step="1" required value="{{ $t['quantity'] }}"></td>
                                        <td class="align-middle">{{ (int)$t['sold'] }}</td>
                                        <td><select class="form-control" name="tt_active[]"><option value="1" {{ $t['isActive'] ? 'selected' : '' }}>{{ trans('lang.yes') }}</option><option value="0" {{ $t['isActive'] ? '' : 'selected' }}>{{ trans('lang.no') }}</option></select></td>
                                        <td class="align-middle">@if ((int)$t['sold'] === 0)<button type="button" class="btn btn-link text-danger p-0 remove-ticket-type" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button>@endif</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addTicketType"><i class="mdi mdi-plus"></i> {{ trans('lang.event_add_ticket_type') }}</button>
                    </fieldset>

                    <fieldset>
                        <legend><i class="mdi mdi-text mr-2"></i>{{ trans('lang.event_page_content') }}</legend>
                        @foreach (['description' => 'lang.description', 'program' => 'lang.event_program', 'practicalInfo' => 'lang.event_practical', 'conditions' => 'lang.event_conditions'] as $k => $label)
                            <div class="form-group row width-100">
                                <label class="col-3 control-label" for="ev_{{ $k }}">{{ trans($label) }}</label>
                                <div class="col-7"><textarea class="form-control" id="ev_{{ $k }}" name="{{ $k }}" rows="4" maxlength="5000">{{ $v($k) }}</textarea></div>
                            </div>
                        @endforeach
                    </fieldset>

                    <fieldset>
                        <legend><i class="mdi mdi-file-pdf mr-2"></i>{{ trans('lang.event_documents') }}</legend>
                        <p class="text-muted">{{ trans('lang.event_documents_help') }}</p>
                        <div id="eventDocuments">
                            @foreach ($docs as $d)
                                <div class="form-group row width-100 event-upload-box event-doc-row">
                                    <div class="col-4"><input type="text" class="form-control" name="doc_name[]" maxlength="120" placeholder="{{ trans('lang.name') }}" value="{{ $d['name'] ?? '' }}"></div>
                                    <div class="col-6">
                                        <input type="file" class="event-upload" data-kind="pdf" accept="application/pdf">
                                        <input type="hidden" class="event-upload-url" name="doc_url[]" value="{{ $d['url'] ?? '' }}">
                                        <a class="event-upload-link" href="{{ $d['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" style="{{ !empty($d['url']) ? '' : 'display:none' }}">{{ trans('lang.event_open_pdf') }}</a>
                                        <span class="form-text text-muted event-upload-status"></span>
                                    </div>
                                    <div class="col-2"><button type="button" class="btn btn-link text-danger p-0 remove-doc" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></div>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addDocument"><i class="mdi mdi-plus"></i> {{ trans('lang.event_add_document') }}</button>
                    </fieldset>

                    <fieldset>
                        <legend><i class="mdi mdi-cash-multiple mr-2"></i>{{ trans('lang.event_status_commission') }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_status">{{ trans('lang.status') }}</label>
                            @php $wasCanceled = ($e['status'] ?? '') === 'canceled'; @endphp
                            <div class="col-7"><select class="form-control" id="ev_status" name="status" data-sold="{{ (int)($e['ticketsSold'] ?? 0) }}" data-was="{{ $e['status'] ?? 'active' }}">
                                @foreach (EventTickets::STATUSES as $s)@if (!$wasCanceled || $s === 'canceled')<option value="{{ $s }}" {{ $v('status', 'active') === $s ? 'selected' : '' }}>{{ trans('lang.event_status_' . $s) }}</option>@endif @endforeach
                            </select>
                            <div class="form-text text-muted">{{ $wasCanceled ? trans('lang.event_canceled_final') : trans('lang.event_status_help') . ' ' . trans('lang.event_cancel_refund_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_status_note">{{ trans('lang.event_status_note') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_status_note" name="statusNote" maxlength="300" value="{{ $v('statusNote') }}" placeholder="{{ trans('lang.event_status_note_placeholder') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_max_per_order">{{ trans('lang.event_max_per_order') }} *</label>
                            <div class="col-7"><input type="number" class="form-control" id="ev_max_per_order" name="maxPerOrder" min="1" max="100" step="1" required value="{{ $v('maxPerOrder', 10) }}">
                            <div class="form-text text-muted">{{ trans('lang.event_max_per_order_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_commission_mode">{{ trans('lang.event_commission') }}</label>
                            <div class="col-7"><select class="form-control" id="ev_commission_mode" name="commission_mode">
                                <option value="section" {{ $cMode === 'section' ? 'selected' : '' }}>{{ trans('lang.event_commission_section') }}</option>
                                <option value="percentage" {{ $cMode === 'percentage' ? 'selected' : '' }}>{{ trans('lang.admin_commission_percentage') }}</option>
                                <option value="fixed" {{ $cMode === 'fixed' ? 'selected' : '' }}>{{ trans('lang.event_commission_fixed') }}</option>
                            </select>
                            <div class="form-text text-muted">{{ trans('lang.event_commission_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50" id="ev_commission_value_row">
                            <label class="col-3 control-label" for="ev_commission_value">{{ trans('lang.admin_commission_value') }}</label>
                            <div class="col-7"><input type="number" class="form-control" id="ev_commission_value" name="commission_value" min="0" step="any" value="{{ $cValue }}"></div>
                        </div>
                    </fieldset>

                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary event-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                        <a href="{{ $event ? route('events.show', $event['id']) : route('events') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="ticketTypeTemplate">
    <tr class="ticket-type-row">
        <td><input type="hidden" name="tt_id[]" value=""><input type="text" class="form-control" name="tt_name[]" maxlength="60" required></td>
        <td><input type="number" class="form-control" name="tt_price[]" min="0" step="any" required></td>
        <td><input type="number" class="form-control" name="tt_quantity[]" min="1" step="1" required></td>
        <td class="align-middle">0</td>
        <td><select class="form-control" name="tt_active[]"><option value="1">{{ trans('lang.yes') }}</option><option value="0">{{ trans('lang.no') }}</option></select></td>
        <td class="align-middle"><button type="button" class="btn btn-link text-danger p-0 remove-ticket-type" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></td>
    </tr>
</template>
<template id="documentTemplate">
    <div class="form-group row width-100 event-upload-box event-doc-row">
        <div class="col-4"><input type="text" class="form-control" name="doc_name[]" maxlength="120" placeholder="{{ trans('lang.name') }}"></div>
        <div class="col-6">
            <input type="file" class="event-upload" data-kind="pdf" accept="application/pdf">
            <input type="hidden" class="event-upload-url" name="doc_url[]" value="">
            <a class="event-upload-link" href="#" target="_blank" rel="noopener noreferrer" style="display:none">{{ trans('lang.event_open_pdf') }}</a>
            <span class="form-text text-muted event-upload-status"></span>
        </div>
        <div class="col-2"><button type="button" class="btn btn-link text-danger p-0 remove-doc" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></div>
    </div>
</template>
@endsection
@section('scripts')
@include('events._upload')
<script type="text/javascript">
    $(function () {
        function regionChanged() {
            var $o = $('#ev_region option:selected');
            $('.ev-currency').text($o.data('currency') || '-');
            $('#ev_tz_label').text($o.val() ? ($o.data('tz') || '') : '');
        }
        function commissionChanged() {
            $('#ev_commission_value_row').toggle($('#ev_commission_mode').val() !== 'section');
        }
        $('#ev_region').on('change', regionChanged);
        $('#ev_commission_mode').on('change', commissionChanged);
        regionChanged();
        commissionChanged();
        $('#addTicketType').on('click', function () {
            if ($('#ticketTypeTable tbody tr').length >= 20) {
                return;
            }
            $('#ticketTypeTable tbody').append($('#ticketTypeTemplate').html());
        });
        $(document).on('click', '.remove-ticket-type', function () {
            if ($('#ticketTypeTable tbody tr').length > 1) {
                $(this).closest('tr').remove();
            }
        });
        $('#addDocument').on('click', function () {
            if ($('#eventDocuments .event-doc-row').length >= 10) {
                return;
            }
            $('#eventDocuments').append($('#documentTemplate').html());
        });
        $(document).on('click', '.remove-doc', function () {
            $(this).closest('.event-doc-row').remove();
        });
        $('#eventForm').on('submit', function (ev) {
            if (!$('input[name=image]').val()) {
                ev.preventDefault();
                alert({!! json_encode(trans('lang.event_image_required')) !!});
                return;
            }
            var $st = $('#ev_status');
            if ($st.val() === 'canceled' && $st.data('was') !== 'canceled' && !confirm({!! json_encode(trans('lang.event_cancel_confirm')) !!})) {
                ev.preventDefault();
            }
        });
    });
</script>
@endsection
