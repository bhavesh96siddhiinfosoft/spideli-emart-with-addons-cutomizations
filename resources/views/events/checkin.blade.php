@extends('layouts.app')
{{-- F5: Event Management > Check-in (the door check of the QR tickets), laid out like the other panel pages. --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $ok = $result && $result['state'] === 'admitted';
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_checkin')])
    <div class="container-fluid">
        @include('events._head', ['icon' => 'booking.png', 'title' => trans('lang.event_checkin'), 'count' => $eventId !== '' ? $recentCount : ''])
        <div class="row">
            <div class="col-12">
                <div class="card border">
                    <div class="card-header d-flex justify-content-between align-items-center border-0">
                        <div class="card-header-title">
                            <h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_checkin_scan') }}</h3>
                            <p class="mb-0 text-dark-2">{{ trans('lang.event_checkin_help') }}</p>
                        </div>
                        <div class="card-header-right d-flex align-items-center">
                            <form method="GET" action="{{ route('event-checkin') }}" id="checkinEventForm">
                                <div class="select-box pl-3 mr-3">
                                    <select id="checkin_event" name="event" class="form-control" onchange="this.form.submit()">
                                        <option value="">{{ trans('lang.event_all_events') }}</option>
                                        @foreach ($events as $id => $title)<option value="{{ $id }}" {{ $eventId === $id ? 'selected' : '' }}>{{ $title }}</option>@endforeach
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('event-checkin.check') }}" id="checkinForm" autocomplete="off">
                            @csrf
                            <input type="hidden" name="event" value="{{ $eventId }}">
                            <div class="input-group mb-2" style="max-width:720px">
                                <input type="text" class="form-control" id="checkin_code" name="code" placeholder="{{ trans('lang.event_checkin_placeholder') }}" maxlength="200" required autofocus>
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-primary">{{ trans('lang.event_checkin_check') }}</button>
                                    <button type="button" class="btn btn-outline-primary" id="checkinCamera"><i class="mdi mdi-camera"></i> {{ trans('lang.event_checkin_camera') }}</button>
                                </div>
                            </div>
                        </form>
                        <div id="checkinReader" style="max-width:360px;display:none" class="mb-3"></div>

                        @if ($result)
                            <div class="alert {{ $ok ? 'alert-success' : 'alert-danger' }} mt-3" id="checkinResult" style="font-size:1.2rem">
                                <strong>{{ trans('lang.event_checkin_' . $result['state']) }}</strong>
                                @if (!empty($result['ticketId']))
                                    <div class="mt-1" style="font-size:1rem">{{ $result['event'] ?? '' }} · {{ $result['type'] ?? '' }}@if (!empty($result['holder'])) · {{ $result['holder'] }}@endif
                                        · {{ trans('lang.event_ticket_no') }} {{ $result['ticketId'] }}
                                        @if ($result['state'] === 'used' && !empty($result['usedAt'])) · {{ trans('lang.event_checkin_used_at') }} {{ EventTickets::display($result['usedAt'], $result['timezone'] ?? null) }}@endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($eventId !== '')
            <div class="table-list">
                <div class="row">
                    <div class="col-12">
                        <div class="card border">
                            <div class="card-header d-flex justify-content-between align-items-center border-0">
                                <div class="card-header-title"><h3 class="text-dark-2 mb-2 h4">{{ trans('lang.event_checkin_recent') }}</h3></div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive m-t-10">
                                    <table id="checkinTable" class="display nowrap table table-hover table-striped table-bordered table event-datatable" cellspacing="0" width="100%" data-empty="{{ trans('lang.event_checkin_none') }}">
                                        <thead><tr><th>{{ trans('lang.event_checkin_used_at') }}</th><th>{{ trans('lang.event_ticket_no') }}</th><th>{{ trans('lang.event_ticket_type') }}</th><th>{{ trans('lang.event_checkin_by') }}</th></tr></thead>
                                        <tbody>
                                        @foreach ($recent as $r)
                                            <tr><td data-order="{{ ($r['usedAt'] ?? null) instanceof \DateTimeInterface ? $r['usedAt']->getTimestamp() : 0 }}">{{ EventTickets::display($r['usedAt'] ?? null) }}</td><td>{{ $r['id'] }}</td><td>{{ $r['ticketTypeName'] ?? '' }}</td><td>{{ $r['usedBy'] ?? '' }}</td></tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
@section('scripts')
@include('events._datatable')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script type="text/javascript">
    $(function () {
        var scanner = null;
        $('#checkinCamera').on('click', function () {
            if (!window.isSecureContext) {   // browsers open the camera only on https (or localhost)
                alert({!! json_encode(trans('lang.event_checkin_needs_https')) !!});
                return;
            }
            if (typeof Html5Qrcode === 'undefined') {
                alert({!! json_encode(trans('lang.event_checkin_no_camera')) !!});
                return;
            }
            if (scanner) {
                scanner.stop().catch(function () {});
                scanner = null;
                $('#checkinReader').hide();
                return;
            }
            $('#checkinReader').show();
            scanner = new Html5Qrcode('checkinReader');
            scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 250 }, function (text) {
                scanner.stop().catch(function () {});
                scanner = null;
                $('#checkin_code').val(text);
                $('#checkinForm').submit();
            }).catch(function (e) {
                console.error(e);
                scanner = null;
                $('#checkinReader').hide();
                alert({!! json_encode(trans('lang.event_checkin_no_camera')) !!});
            });
        });
    });
</script>
@endsection
