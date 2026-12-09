{{-- Company routes (Carpool OF3 c): the page title, breadcrumb and messages. Needs $pageTitle; optional $crumbs = [label => url]. --}}
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ trans('lang.company_owners_management') }}</li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
@if (session('cr_ok'))<div class="alert alert-success mx-3" id="cr_ok">{{ session('cr_ok') }}</div>@endif
@if (session('cr_error'))<div class="alert alert-danger mx-3" id="cr_error">{{ session('cr_error') }}</div>@endif
@if (!empty($error))<div class="alert alert-danger mx-3">{{ $error }}</div>@endif
