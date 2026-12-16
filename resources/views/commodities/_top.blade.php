{{-- Commodities: the page title and breadcrumb (as the other panel pages), then the messages.
     Needs $pageTitle; optional $area (the menu heading, default Commodities Management), $crumbs = [label => url] between "Commodities Management" and the title. --}}
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ $area ?? trans('lang.com_management') }}</li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
@if (session('com_ok') || session('com_error') || session('com_errors') || !empty($error))
<div class="container-fluid">
    @if (session('com_ok'))<div class="alert alert-success" id="com_ok">{{ session('com_ok') }}</div>@endif
    @if (session('com_error'))<div class="alert alert-danger" id="com_error">{{ session('com_error') }}</div>@endif
    @if (session('com_errors'))<div class="alert alert-danger" id="com_errors"><ul class="mb-0">@foreach (session('com_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
</div>
@endif
<style>
    .com-info-list li { align-items: flex-start !important; }
    .com-info-list label { min-width: 160px; width: 160px; flex-shrink: 0; padding-right: 24px; }
    .com-info-list span { flex: 1; word-break: break-word; }
</style>
