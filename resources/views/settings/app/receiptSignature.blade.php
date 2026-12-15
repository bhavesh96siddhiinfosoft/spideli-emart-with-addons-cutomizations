@extends('layouts.app')
@section('content')
{{-- F65 (client, 15 Dec 2026): Spideli's signature on every receipt (admin, website, store and provider print pages, the apps). --}}
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center"><h3 class="text-themecolor">{{ trans('lang.f65_title') }}</h3></div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.f65_title') }}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <div class="card"><div class="card-body">
            <p class="text-muted">{{ trans('lang.f65_intro') }}</p>
            <form method="POST" action="{{ route('settings.app.receiptSignature.save') }}" enctype="multipart/form-data" id="receipt-signature-form">
                @csrf
                <div class="form-group row width-100">
                    <div class="col-12 form-check">
                        <input type="checkbox" class="form-check-input" id="enabled" name="enabled" value="1" {{ old('enabled', $s['enabled'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="enabled">{{ trans('lang.f65_enabled') }}</label>
                    </div>
                </div>
                <div class="form-group row width-50">
                    <label class="col-3 control-label" for="name">{{ trans('lang.f65_name') }}</label>
                    <div class="col-7"><input type="text" class="form-control" id="name" name="name" maxlength="80" value="{{ old('name', $s['name'] ?? '') }}" placeholder="Spideli SA">
                        <div class="form-text text-muted">{{ trans('lang.f65_name_help') }}</div></div>
                </div>
                <div class="form-group row width-50">
                    <label class="col-3 control-label" for="title">{{ trans('lang.f65_signer_title') }}</label>
                    <div class="col-7"><input type="text" class="form-control" id="title" name="title" maxlength="80" value="{{ old('title', $s['title'] ?? '') }}" placeholder="{{ trans('lang.f65_signer_title_ph') }}"></div>
                </div>
                <div class="form-group row width-100">
                    <label class="col-3 control-label" for="image">{{ trans('lang.f65_image') }}</label>
                    <div class="col-7">
                        <input type="file" class="form-control" id="image" name="image" accept="image/png,image/jpeg">
                        <div class="form-text text-muted">{{ trans('lang.f65_image_help') }}</div>
                        @if (!empty($s['image']))
                            <div class="mt-2" id="current-signature"><img src="{{ $s['image'] }}" alt="" style="max-height:90px;max-width:260px;border:1px solid #eee;padding:4px;background:#fff">
                                <div class="form-check mt-1"><input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1"><label class="form-check-label" for="remove_image">{{ trans('lang.f65_remove_image') }}</label></div></div>
                        @endif
                    </div>
                </div>
                <div class="form-group row width-100">
                    <label class="col-3 control-label">{{ trans('lang.f65_preview') }}</label>
                    <div class="col-7"><div id="signature-preview" style="border:1px dashed #ccc;padding:10px;background:#fff;text-align:right;min-height:40px"></div></div>
                </div>
                <div class="text-center"><button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button></div>
            </form>
        </div></div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    /* The preview draws the same block as the receipts (spideliReceiptSignatureHtml, partials/receipt_signature). */
    $(function () {
        var current = {!! json_encode(['image' => $s['image'] ?? '']) !!}.image;
        function draw(img) {
            var html = spideliReceiptSignatureHtml({ enabled: true, name: $('#name').val(), title: $('#title').val(), image: $('#remove_image').is(':checked') ? '' : img });
            $('#signature-preview').html(html || '<span class="text-muted">-</span>');
        }
        $('#name, #title').on('input', function () { draw(current); });
        $('#remove_image').on('change', function () { draw(current); });
        $('#image').on('change', function () {
            var f = this.files && this.files[0];
            if (!f) { draw(current); return; }
            var r = new FileReader(); r.onload = function (e) { current = e.target.result; draw(current); }; r.readAsDataURL(f);
        });
        draw(current);
    });
</script>
@include('partials.receipt_signature')
@endsection
