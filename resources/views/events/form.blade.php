@extends('layouts.app')
{{-- F5: Event Management > Events > create / edit. The event belongs to the Event section (no choice here); dates are
     in the local time of the event's region; the address comes from Google with a pin that can be moved. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $e = $event ?: [];
    $v = function ($k, $d = '') use ($e) { return old($k, $e[$k] ?? $d); };
    $title = $event ? trans('lang.event_edit') : trans('lang.event_create');
    $regionId = old('regionId', $e['regionId'] ?? (count($regions) === 1 ? array_key_first($regions) : ''));
    // date and times in the event's zone: an end the next day before the start time is the same evening (21:00 - 00:00)
    $zone = new DateTimeZone($tz ?: config('app.timezone'));
    $sAt = ($e['startAt'] ?? null) instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($e['startAt'])->setTimezone($zone) : null;
    $eAt = ($e['endAt'] ?? null) instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($e['endAt'])->setTimezone($zone) : null;
    $endDateValue = '';
    if ($sAt && $eAt && $eAt->format('Y-m-d') !== $sAt->format('Y-m-d')
        && !($eAt->format('Y-m-d') === $sAt->modify('+1 day')->format('Y-m-d') && $eAt->format('H:i') <= $sAt->format('H:i'))) {
        $endDateValue = $eAt->format('Y-m-d');
    }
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
    @include('events._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.event_plural') => route('events')]])
    <form method="POST" action="{{ $event ? route('events.update', $event['id']) : route('events.store') }}" id="eventForm">
        @csrf
        <div>
            <div class="card-body">
                @if (!$sections)
                    <div class="alert alert-warning">{{ trans('lang.event_no_section') }}</div>
                @endif
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                    <fieldset>
                        <legend>{{ trans('lang.event_general') }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_title">{{ trans('lang.event_name') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_title" name="title" maxlength="150" required value="{{ $v('title') }}">
                                <div class="form-text text-muted">{{ trans('lang.event_section_is', ['name' => $sectionName]) }}</div></div>
                        </div>
                        <div class="form-group row width-50 event-select2-box">
                            <label class="col-3 control-label" for="ev_region">{{ trans('lang.event_region') }}</label>
                            <div class="col-7"><select class="form-control event-select2" id="ev_region" name="regionId" required data-placeholder="{{ trans('lang.event_select_region') }}">
                                <option value=""></option>
                                @foreach ($regions as $id => $r)<option value="{{ $id }}" data-currency="{{ $r['currency'] ?? '' }}" data-country="{{ strtolower($r['countryCode'] ?? '') }}" data-country-name="{{ $r['countryName'] ?? ($r['name'] ?? '') }}" data-tz="{{ EventTickets::timezoneFor($r['countryCode'] ?? '') }}" {{ $regionId === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>@endforeach
                            </select>
                            <div class="form-text text-muted">{{ trans('lang.event_region_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50 event-select2-box">
                            <label class="col-3 control-label" for="ev_category">{{ trans('lang.event_category') }}</label>
                            <div class="col-7"><select class="form-control event-select2" id="ev_category" name="categoryId" required data-placeholder="{{ trans('lang.event_select_category') }}">
                                <option value=""></option>
                                @foreach ($categories as $id => $cat)<option value="{{ $id }}" {{ $v('categoryId') === $id ? 'selected' : '' }}>{{ $cat['name'] }}</option>@endforeach
                            </select>
                            @if (!$categories)<div class="form-text text-danger">{{ trans('lang.event_category_none') }}</div>@endif</div>
                        </div>
                        <div class="form-group row width-50 event-select2-box">
                            <label class="col-3 control-label" for="ev_organizer">{{ trans('lang.event_organizer') }}</label>
                            <div class="col-7"><select class="form-control event-select2" id="ev_organizer" name="organizerId" required data-placeholder="{{ trans('lang.event_select_organizer') }}">
                                <option value=""></option>
                                @foreach ($organizers as $id => $o)<option value="{{ $id }}" {{ $v('organizerId') === $id ? 'selected' : '' }}>{{ $o['name'] }}</option>@endforeach
                            </select>
                            @if (!$organizers)<div class="form-text text-danger">{{ trans('lang.event_organizer_none') }}</div>@endif</div>
                        </div>
                        <div class="form-group row width-100 event-upload-box">
                            <label class="col-3 control-label">{{ trans('lang.image') }}</label>
                            <div class="col-7">
                                <input type="file" class="event-upload" data-kind="image" accept="image/*">
                                <input type="hidden" class="event-upload-url" name="image" value="{{ $v('image') }}">
                                <div class="placeholder_img_thumb mt-2"><img class="event-upload-preview rounded" src="{{ $v('image') }}" alt="" style="max-width:220px;{{ $v('image') ? '' : 'display:none' }}"></div>
                                <div class="form-text text-muted event-upload-status">{{ trans('lang.event_image_rule') }}</div>
                            </div>
                        </div>
                        <div class="form-check width-50">
                            <input type="checkbox" id="ev_published" name="isPublished" value="1" {{ $checked('isPublished', false) }}>
                            <label class="col-8 control-label" for="ev_published">{{ trans('lang.event_published_label') }}</label>
                        </div>
                        <div class="form-check width-50">
                            <input type="checkbox" id="ev_featured" name="isFeatured" value="1" {{ $checked('isFeatured', false) }}>
                            <label class="col-8 control-label" for="ev_featured">{{ trans('lang.event_featured_label') }}</label>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.event_date_time') }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_date">{{ trans('lang.event_date') }}</label>
                            <div class="col-7"><input type="date" class="form-control" id="ev_date" name="eventDate" required value="{{ old('eventDate', $sAt ? $sAt->format('Y-m-d') : '') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_start_time">{{ trans('lang.event_start_time') }}</label>
                            <div class="col-7"><input type="time" class="form-control" id="ev_start_time" name="startTime" required value="{{ old('startTime', $sAt ? $sAt->format('H:i') : '') }}"></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_end_time">{{ trans('lang.event_end_time') }}</label>
                            <div class="col-7"><input type="time" class="form-control" id="ev_end_time" name="endTime" value="{{ old('endTime', $eAt ? $eAt->format('H:i') : '') }}">
                                <div class="form-text text-muted" id="ev_end_hint">{{ trans('lang.event_end_time_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_end_date">{{ trans('lang.event_end_date') }}</label>
                            <div class="col-7"><input type="date" class="form-control" id="ev_end_date" name="endDate" value="{{ old('endDate', $endDateValue) }}">
                                <div class="form-text text-muted">{{ trans('lang.event_end_date_help') }}</div></div>
                        </div>
                        <div class="form-group row width-100"><div class="col-12 form-text text-muted">{{ trans('lang.event_time_help') }} <strong id="ev_tz_label"></strong></div></div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.event_venue_access') }}</legend>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_venue">{{ trans('lang.event_venue') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_venue" name="venueName" maxlength="150" required value="{{ $v('venueName') }}">
                                <div class="form-text text-muted">{{ trans('lang.event_venue_help') }}</div></div>
                        </div>
                        <div class="form-group row width-50">
                            <label class="col-3 control-label" for="ev_address">{{ trans('lang.address') }}</label>
                            <div class="col-7"><input type="text" class="form-control" id="ev_address" name="venueAddress" maxlength="300" autocomplete="off" placeholder="{{ trans('lang.event_address_search') }}" value="{{ $v('venueAddress') }}">
                                <div class="form-text text-muted">{{ trans('lang.event_address_help') }}</div></div>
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
                            <div class="col-12">
                                <div id="event_map" class="border rounded" style="height:320px;width:100%"></div>
                                <div class="form-text text-muted mt-1" id="event_map_note">{{ trans('lang.event_map_help') }}</div>
                            </div>
                        </div>
                        <div class="form-group row width-100">
                            <label class="col-3 control-label" for="ev_access">{{ trans('lang.event_access') }}</label>
                            <div class="col-7"><textarea class="form-control" id="ev_access" name="accessInfo" rows="3" maxlength="5000">{{ $v('accessInfo') }}</textarea></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.event_ticket_types') }}</legend>
                        <p class="text-muted">{{ trans('lang.event_ticket_types_help') }}</p>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="ticketTypeTable">
                                <thead><tr><th>{{ trans('lang.event_ticket_type') }}</th><th>{{ trans('lang.price') }} (<span class="ev-currency"></span>)</th><th>{{ trans('lang.event_quantity') }}</th><th>{{ trans('lang.event_sold') }}</th><th>{{ trans('lang.event_on_sale') }}</th><th class="text-center">{{ trans('lang.actions') }}</th></tr></thead>
                                <tbody>
                                @foreach ($rows as $t)
                                    <tr class="ticket-type-row">
                                        <td><input type="hidden" name="tt_id[]" value="{{ $t['id'] }}"><input type="text" class="form-control" name="tt_name[]" maxlength="60" required value="{{ $t['name'] }}"></td>
                                        <td><input type="number" class="form-control" name="tt_price[]" min="0" step="any" required value="{{ $t['price'] }}"></td>
                                        <td><input type="number" class="form-control" name="tt_quantity[]" min="{{ max(1, (int)$t['sold']) }}" step="1" required value="{{ $t['quantity'] }}"></td>
                                        <td class="align-middle">{{ (int)$t['sold'] }}</td>
                                        <td><select class="form-control" name="tt_active[]"><option value="1" {{ $t['isActive'] ? 'selected' : '' }}>{{ trans('lang.yes') }}</option><option value="0" {{ $t['isActive'] ? '' : 'selected' }}>{{ trans('lang.no') }}</option></select></td>
                                        <td class="align-middle text-center">@if ((int)$t['sold'] === 0)<button type="button" class="btn btn-sm btn-danger remove-ticket-type" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button>@endif</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm" id="addTicketType"><i class="mdi mdi-plus mr-1"></i>{{ trans('lang.event_add_ticket_type') }}</button>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.event_page_content') }}</legend>
                        @foreach (['description' => 'lang.description', 'program' => 'lang.event_program', 'practicalInfo' => 'lang.event_practical', 'conditions' => 'lang.event_conditions'] as $k => $label)
                            <div class="form-group row width-100">
                                <label class="col-3 control-label" for="ev_{{ $k }}">{{ trans($label) }}</label>
                                <div class="col-7"><textarea class="form-control" id="ev_{{ $k }}" name="{{ $k }}" rows="4" maxlength="5000">{{ $v($k) }}</textarea></div>
                            </div>
                        @endforeach
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.event_documents') }}</legend>
                        <p class="text-muted">{{ trans('lang.event_documents_help') }}</p>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="eventDocumentsTable">
                                <thead><tr><th style="width:35%">{{ trans('lang.event_document_name') }}</th><th>{{ trans('lang.event_document_file') }}</th><th class="text-center" style="width:110px">{{ trans('lang.actions') }}</th></tr></thead>
                                <tbody id="eventDocuments">
                                @foreach ($docs as $d)
                                    @include('events._doc_row', ['d' => $d])
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted small" id="noDocuments" style="{{ $docs ? 'display:none' : '' }}">{{ trans('lang.event_no_documents') }}</p>
                        <button type="button" class="btn btn-primary btn-sm" id="addDocument"><i class="mdi mdi-plus mr-1"></i>{{ trans('lang.event_add_document') }}</button>
                    </fieldset>

                    <fieldset>
                        <legend>{{ trans('lang.event_status_commission') }}</legend>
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
                            <label class="col-3 control-label" for="ev_max_per_order">{{ trans('lang.event_max_per_order') }}</label>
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
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="submit" class="btn btn-primary save-form-btn event-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ $event ? route('events.show', $event['id']) : route('events') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </form>
</div>

<template id="ticketTypeTemplate">
    <tr class="ticket-type-row">
        <td><input type="hidden" name="tt_id[]" value=""><input type="text" class="form-control" name="tt_name[]" maxlength="60" required></td>
        <td><input type="number" class="form-control" name="tt_price[]" min="0" step="any" required></td>
        <td><input type="number" class="form-control" name="tt_quantity[]" min="1" step="1" required></td>
        <td class="align-middle">0</td>
        <td><select class="form-control" name="tt_active[]"><option value="1">{{ trans('lang.yes') }}</option><option value="0">{{ trans('lang.no') }}</option></select></td>
        <td class="align-middle text-center"><button type="button" class="btn btn-sm btn-danger remove-ticket-type" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></td>
    </tr>
</template>
<template id="documentTemplate">@include('events._doc_row', ['d' => []])</template>
@endsection
@section('scripts')
@include('events._upload')
<script type="text/javascript">
    $(function () {
        $('.event-select2').each(function () {
            $(this).select2({ placeholder: $(this).data('placeholder'), width: '100%' });
        });
        function regionChanged() {
            var $o = $('#ev_region option:selected');
            $('.ev-currency').text($o.data('currency') || '-');
            $('#ev_tz_label').text($o.val() ? ($o.data('tz') || '') : '');
            if (window.eventAutocomplete && $o.data('country')) {
                try { window.eventAutocomplete.setComponentRestrictions({ country: String($o.data('country')) }); } catch (err) {}
            }
        }
        function commissionChanged() {
            $('#ev_commission_value_row').toggle($('#ev_commission_mode').val() !== 'section');
        }
        function endHint() {   // says when the event ends after midnight
            var s = $('#ev_start_time').val(), t = $('#ev_end_time').val(), d = $('#ev_end_date').val();
            $('#ev_end_hint').text(t && s && !d && t <= s ? {!! json_encode(trans('lang.event_ends_next_day')) !!} : {!! json_encode(trans('lang.event_end_time_help')) !!});
        }
        $('#ev_region').on('change', regionChanged);
        $('#ev_commission_mode').on('change', commissionChanged);
        $('#ev_start_time, #ev_end_time, #ev_end_date').on('change input', endHint);
        regionChanged();
        commissionChanged();
        endHint();
        $('#addTicketType').on('click', function () {
            if ($('#ticketTypeTable tbody tr').length < 20) {
                $('#ticketTypeTable tbody').append($('#ticketTypeTemplate').html());
            }
        });
        $(document).on('click', '.remove-ticket-type', function () {
            if ($('#ticketTypeTable tbody tr').length > 1) {
                $(this).closest('tr').remove();
            }
        });
        function docsChanged() { $('#noDocuments').toggle(!$('#eventDocuments tr').length); }
        $('#addDocument').on('click', function () {
            if ($('#eventDocuments tr').length < 10) {
                $('#eventDocuments').append($('#documentTemplate').html());
                docsChanged();
            }
        });
        $(document).on('click', '.remove-doc', function () {
            $(this).closest('tr').remove();
            docsChanged();
        });
        $(document).on('change', 'input.event-upload[data-kind=pdf]', function () {
            var f = this.files && this.files[0];
            $(this).closest('tr').find('.event-doc-file-name').text(f ? f.name : '');
            var $name = $(this).closest('tr').find('input[name="doc_name[]"]');
            if (f && !$name.val()) { $name.val(f.name.replace(/\.pdf$/i, '')); }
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

        /* ---- the address: Google suggestions, and a pin that can be moved ----
         * Google Maps is not ready on document ready (the layout loads it after reading the key), so wait for it, as
         * the store form does. A place is read with the layout's spideliPlaceToLocation(), which never throws. */
        var map = null, marker = null, geocoder = null;
        function coords() {
            var p = typeof spideliParseLatLng === 'function' ? spideliParseLatLng($('#ev_lat').val(), $('#ev_lng').val()) : { ok: false };
            return p.ok ? { lat: p.lat, lng: p.lng } : null;
        }
        function round(v) { return Math.round(Number(v) * 1000000) / 1000000; }
        function setPin(pos, zoom) {
            if (!map) { return; }
            marker.setPosition(pos);
            marker.setVisible(true);
            map.panTo(pos);
            if (zoom) { map.setZoom(zoom); }
        }
        function fromPin(latLng) {   // the pin was moved: its coordinates, then the address there
            $('#ev_lat').val(round(latLng.lat()));
            $('#ev_lng').val(round(latLng.lng()));
            geocoder.geocode({ location: latLng }, function (results, status) {
                if (status === 'OK' && results && results[0]) {
                    $('#ev_address').val(results[0].formatted_address);
                }
            });
        }
        function startMap() {
            var el = document.getElementById('event_map');
            geocoder = new google.maps.Geocoder();
            var at = coords();
            map = new google.maps.Map(el, { center: at || { lat: 3.848, lng: 11.502 }, zoom: at ? 16 : 5, mapTypeControl: false, streetViewControl: false });
            marker = new google.maps.Marker({ map: map, position: at || map.getCenter(), draggable: true, visible: !!at });
            marker.addListener('dragend', function (ev) { fromPin(ev.latLng); });
            map.addListener('click', function (ev) { setPin(ev.latLng); fromPin(ev.latLng); });
            if (!at) {   // no place yet: show the region's country
                var name = $('#ev_region option:selected').data('country-name');
                if (name) {
                    geocoder.geocode({ address: String(name) }, function (r, status) {
                        if (status === 'OK' && r && r[0] && !coords()) { map.fitBounds(r[0].geometry.viewport); }
                    });
                }
            }
            var input = document.getElementById('ev_address');
            var country = $('#ev_region option:selected').data('country');
            window.eventAutocomplete = new google.maps.places.Autocomplete(input, country ? { componentRestrictions: { country: String(country) } } : {});
            window.eventAutocomplete.addListener('place_changed', function () {
                var picked = spideliPlaceToLocation(window.eventAutocomplete.getPlace());
                if (picked.address) { $('#ev_address').val(picked.address); }
                if (picked.ok) {
                    $('#ev_lat').val(round(picked.lat));
                    $('#ev_lng').val(round(picked.lng));
                    setPin({ lat: picked.lat, lng: picked.lng }, 16);
                }
            });
            $('#ev_lat, #ev_lng').on('change', function () { var p = coords(); if (p) { setPin(p, 16); } });
            $(input).on('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); } });   // Enter picks, never submits
        }
        var waited = 0;
        var wait = setInterval(function () {
            if (typeof google !== 'undefined' && google.maps && google.maps.places) {
                clearInterval(wait);
                try { startMap(); } catch (err) { console.warn('event map', err); $('#event_map').hide(); }
                return;
            }
            waited += 250;
            if (waited >= 15000) {
                clearInterval(wait);
                $('#event_map').hide();
                $('#event_map_note').text({!! json_encode(trans('lang.event_map_unavailable')) !!});
            }
        }, 250);
    });
</script>
@endsection
