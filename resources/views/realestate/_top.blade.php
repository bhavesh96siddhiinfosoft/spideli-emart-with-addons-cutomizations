{{-- Real Estate: the page title and breadcrumb (as the other panel pages), then the messages.
     Needs $pageTitle; optional $crumbs = [label => url] between "Real Estate Management" and the title. --}}
@if (empty($messagesOnly))
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ trans('lang.re_management') }}</li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
@endif
@if (session('re_ok') || session('re_error') || !empty($error) || (isset($errors) && $errors->any()))
<div class="container-fluid">
    @if (session('re_ok'))
        <div class="alert alert-success">{{ session('re_ok') }}</div>
    @endif
    @if (session('re_error'))
        <div class="alert alert-danger">{{ session('re_error') }}</div>
    @endif
    @if (!empty($error))
        <div class="alert alert-danger">{{ $error }}</div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
    @endif
</div>
@endif
<style>
    /* Real Estate pages: label column of the detail lists, as the event page (long labels) */
    .re-info-list li { align-items: flex-start !important; }
    .re-info-list label { min-width: 160px; width: 160px; flex-shrink: 0; padding-right: 24px; }
    .re-info-list span { flex: 1; word-break: break-word; }
    .re-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
    .re-gallery img { width: 140px; height: 100px; object-fit: cover; border-radius: 6px; margin: 0 8px 8px 0; }
    .re-reason { max-width: 260px; }
    .re-overdue td { background: #fdecea !important; }
</style>
