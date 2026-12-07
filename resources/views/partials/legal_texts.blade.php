{{-- F51 (client, 7 Dec 2026): each app has its own Terms and Conditions / Privacy Policy. Used by terms_conditions/index and
     privacy_policy/index. Params: $title. Fields in settings/{doc}: {field} (Customers, the text every app read before F51),
     {field}_driver, {field}_store, {field}_provider (empty = the app shows the Customers text). Script: legal_texts_js. --}}
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center"><h3 class="text-themecolor">{{ $title }}</h3></div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ $title }}</li>
            </ol>
        </div>
    </div>
    <div class="card-body">
        <div class="error_top" style="display:none"></div>
        <p class="text-dark-2 mb-3">{{ trans('lang.legal_per_app_help') }}</p>
        <ul class="nav nav-tabs mb-3" id="legal-tabs" role="tablist">
            @foreach (['' => 'legal_for_customers', '_driver' => 'legal_for_drivers', '_store' => 'legal_for_stores', '_provider' => 'legal_for_providers'] as $suffix => $label)
                <li class="nav-item"><a class="nav-link {{ $suffix === '' ? 'active' : '' }}" data-toggle="tab" role="tab" href="#legal-tab{{ $suffix ?: '_customer' }}">{{ trans('lang.' . $label) }}
                    <span class="legal-state" data-for="{{ $suffix }}"></span></a></li>
            @endforeach
        </ul>
        <div class="tab-content">
            @foreach (['', '_driver', '_store', '_provider'] as $suffix)
                <div class="tab-pane {{ $suffix === '' ? 'active' : '' }}" id="legal-tab{{ $suffix ?: '_customer' }}" role="tabpanel">
                    <div class="terms-cond vendor_payout_create row"><div class="vendor_payout_create-inner"><fieldset>
                        <legend>{{ $title }}: {{ trans('lang.' . ['' => 'legal_for_customers', '_driver' => 'legal_for_drivers', '_store' => 'legal_for_stores', '_provider' => 'legal_for_providers'][$suffix]) }}</legend>
                        <p class="text-muted small mb-2">{{ $suffix === '' ? trans('lang.legal_customers_note') : trans('lang.legal_empty_note') }}</p>
                        <div class="form-group width-100"><textarea class="form-control col-7 legal-text" data-for="{{ $suffix }}" id="legal_text{{ $suffix ?: '_customer' }}"></textarea></div>
                    </fieldset></div></div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="form-group col-12 text-center btm-btn">
        <button type="button" class="btn btn-primary edit-setting-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
        <a href="{!! route('users') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
    </div>
</div>
