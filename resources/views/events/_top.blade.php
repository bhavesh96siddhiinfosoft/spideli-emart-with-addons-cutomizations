{{-- F5 Event Management: page title, tabs and messages. Needs $pageTitle and $tab. --}}
@php
    $eventPerms = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ trans('lang.event_management') }}</li>
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
<div class="container-fluid">
    <div class="payment-top-tab mb-3">
        <ul class="nav nav-tabs card-header-tabs align-items-end">
            <li class="nav-item"><a class="nav-link {{ $tab == 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            @if (in_array('events', $eventPerms))
                <li class="nav-item"><a class="nav-link {{ $tab == 'events' ? 'active' : '' }}" href="{{ route('events') }}">{{ trans('lang.event_plural') }}</a></li>
            @endif
            @if (in_array('event.categories', $eventPerms))
                <li class="nav-item"><a class="nav-link {{ $tab == 'categories' ? 'active' : '' }}" href="{{ route('event-categories') }}">{{ trans('lang.event_category_plural') }}</a></li>
            @endif
            @if (in_array('event.organizers', $eventPerms))
                <li class="nav-item"><a class="nav-link {{ $tab == 'organizers' ? 'active' : '' }}" href="{{ route('event-organizers') }}">{{ trans('lang.event_organizer_plural') }}</a></li>
            @endif
            @if (in_array('event.sales', $eventPerms))
                <li class="nav-item"><a class="nav-link {{ $tab == 'sales' ? 'active' : '' }}" href="{{ route('event-sales') }}">{{ trans('lang.event_sales') }}</a></li>
            @endif
            @if (in_array('event.checkin', $eventPerms))
                <li class="nav-item"><a class="nav-link {{ $tab == 'checkin' ? 'active' : '' }}" href="{{ route('event-checkin') }}">{{ trans('lang.event_checkin') }}</a></li>
            @endif
            @if (in_array('event.payouts', $eventPerms))
                <li class="nav-item"><a class="nav-link {{ $tab == 'payouts' ? 'active' : '' }}" href="{{ route('event-payouts') }}">{{ trans('lang.event_payouts') }}</a></li>
            @endif
        </ul>
    </div>
    @if (session('event_ok'))
        <div class="alert alert-success">{{ session('event_ok') }}</div>
    @endif
    @if (session('event_error'))
        <div class="alert alert-danger">{{ session('event_error') }}</div>
    @endif
    @if (!empty($error))
        <div class="alert alert-danger">{{ $error }}</div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
    @endif
</div>
