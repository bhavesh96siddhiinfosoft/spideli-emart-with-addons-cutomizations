{{-- Car Rental marketplace (point 79): the page title and breadcrumb, then the messages.
     Needs $pageTitle; optional $area (default Car Rental Management), $crumbs = [label => url] between it and the title. --}}
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ $area ?? trans('lang.rm_management') }}</li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
@if (session('rm_ok') || session('rm_error') || session('rm_errors') || !empty($error) || (isset($errors) && $errors->any()))
<div class="container-fluid">
    @if (session('rm_ok'))<div class="alert alert-success" id="rm_ok">{{ session('rm_ok') }}</div>@endif
    @if (session('rm_error'))<div class="alert alert-danger" id="rm_error">{{ session('rm_error') }}</div>@endif
    @if (session('rm_errors'))<div class="alert alert-danger" id="rm_errors"><ul class="mb-0">@foreach (session('rm_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
    @if (isset($errors) && $errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
</div>
@endif
<style>
    .tr-info-list li { align-items: flex-start !important; }
    .tr-info-list label { min-width: 160px; width: 160px; flex-shrink: 0; padding-right: 24px; }
    .tr-info-list span { flex: 1; word-break: break-word; }
    .tr-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
</style>
