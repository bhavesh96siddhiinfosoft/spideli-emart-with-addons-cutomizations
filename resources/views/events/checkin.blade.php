@extends('layouts.app')
{{-- F5: Event Management > Check-in (the door check of the QR tickets). --}}
@section('content')
@php
    use App\Helpers\EventTickets;
    $ok = $result && $result['state'] === 'admitted';
@endphp
<div class="page-wrapper">
    @include('events._top', ['pageTitle' => trans('lang.event_checkin'), 'tab' => 'checkin'])
    <div class="container-fluid">
        <div class="card border mb-4">
            <div class="card-header border-0">
                <h3 class="text-dark-2 mb-1 h4">{{ trans('lang.event_checkin') }}</h3>
                <p class="mb-0 text-dark-2">{{ trans('lang.event_checkin_help') }}</p>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('event-checkin') }}" class="form-inline mb-3" id="checkinEventForm">
                    <label class="mr-2" for="checkin_event">{{ trans('lang.event_singular') }}</label>
                    <select id="checkin_event" name="event" class="form-control mr-2" onchange="this.form.submit()">
                        <option value="">{{ trans('lang.event_all_events') }}</option>
                        @foreach ($events as $id => $title)<option value="{{ $id }}" {{ $eventId === $id ? 'selected' : '' }}>{{ $title }}</option>@endforeach
                    </select>
                </form>
                <form method="POST" action="{{ route('event-checkin.check') }}" id="checkinForm" autocomplete="off">
                    @csrf
                    <input type="hidden" name="event" value="{{ $eventId }}">
                    <div class="input-group mb-2" style="max-width:640px">
                        <input type="text" class="form-control" id="checkin_code" name="code" placeholder="SPDEVT:..." maxlength="200" required autofocus>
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

        @if ($eventId !== '')
            <div class="card border">
                <div class="card-header border-0"><h3 class="text-dark-2 mb-0 h4">{{ trans('lang.event_checkin_recent') }} <span class="counter ml-2">{{ $recentCount }}</span></h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead><tr><th>{{ trans('lang.event_checkin_used_at') }}</th><th>{{ trans('lang.event_ticket_no') }}</th><th>{{ trans('lang.event_ticket_type') }}</th><th>{{ trans('lang.event_checkin_by') }}</th></tr></thead>
                            <tbody>
                            @forelse ($recent as $r)
                                <tr><td>{{ EventTickets::display($r['usedAt'] ?? null) }}</td><td>{{ $r['id'] }}</td><td>{{ $r['ticketTypeName'] ?? '' }}</td><td>{{ $r['usedBy'] ?? '' }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.event_checkin_none') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
@section('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script type="text/javascript">
    $(function () {
        var scanner = null;
        $('#checkinCamera').on('click', function () {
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
