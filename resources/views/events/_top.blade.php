{{-- F5 Event Management: the page title and breadcrumb (as the other panel pages), then the messages.
     Needs $pageTitle; optional $crumbs = [label => url] between "Event Management" and the title. --}}
@if (empty($messagesOnly))
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ trans('lang.event_management') }}</li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
@endif
@if (session('event_ok') || session('event_error') || !empty($error) || (isset($errors) && $errors->any()))
<div class="container-fluid">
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
@endif
