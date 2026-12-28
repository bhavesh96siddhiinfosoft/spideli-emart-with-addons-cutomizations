@extends('layouts.app')
{{-- Car Rental > Rental companies > create / edit (as the transport companies). A new company gets its login for the Store
     panel (an e-mail and a password); editing never changes the login. R10: Spideli's commission (the region's, or this company's
     own percentage). --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($row) { return old($k, $row[$k] ?? $d); };
    $title = $row ? trans('lang.rm_company_edit') : trans('lang.rm_company_create');
    $secSel = old('sectionId', $row['sectionId'] ?? $currentSection);
    $regSel = old('regionId', $row['regionId'] ?? '');
    $ownRate = \App\Helpers\Rental::ownRate($row);
    $cMode = old('commissionMode', $ownRate !== null ? 'percentage' : 'region');
    $cValue = old('commissionValue', $ownRate ?? '');
@endphp
<div class="page-wrapper">
    @include('rental_market._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.rm_company_plural') => route('rm.companies')]])
    <form method="POST" action="{{ $row ? route('rm.companies.update', $row['id']) : route('rm.companies.store') }}" id="rmCompanyForm" autocomplete="off">
        @csrf
        <div>
            <div class="card-body">
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.rm_company_details') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_name">{{ trans('lang.rm_company_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_name" name="name" maxlength="120" required value="{{ $v('name') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_legal">{{ trans('lang.rm_legal_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_legal" name="legalName" maxlength="160" value="{{ $v('legalName') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_reg">{{ trans('lang.rm_registration_number') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_reg" name="registrationNumber" maxlength="80" value="{{ $v('registrationNumber') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_section">{{ trans('lang.section') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="ra_section" name="sectionId" required>
                                        <option value="">{{ trans('lang.rm_choose') }}</option>
                                        @foreach ($sections as $id => $name)
                                            <option value="{{ $id }}" {{ $secSel === $id ? 'selected' : '' }}>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                    @if (!$sections)<div class="form-text text-danger">{{ trans('lang.rm_no_section') }}</div>@endif
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_region">{{ trans('lang.rm_region') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="ra_region" name="regionId" required>
                                        <option value="">{{ trans('lang.rm_choose') }}</option>
                                        @foreach ($regions as $id => $r)
                                            <option value="{{ $id }}" {{ $regSel === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row width-100">
                                <label class="col-3 control-label" for="ra_desc">{{ trans('lang.description') }}</label>
                                <div class="col-7"><textarea rows="4" class="form-control" id="ra_desc" name="description" maxlength="2000">{{ $v('description') }}</textarea></div>
                            </div>
                            <div class="form-group row width-100 re-upload-box">
                                <label class="col-3 control-label">{{ trans('lang.rm_logo') }}</label>
                                <div class="col-7">
                                    <input type="file" class="re-upload" data-kind="image" accept="image/*">
                                    <input type="hidden" class="re-upload-url" name="logo" value="{{ $v('logo') }}">
                                    <div class="placeholder_img_thumb mt-2"><img class="re-upload-preview rounded" src="{{ $v('logo') }}" alt="" style="max-width:120px;{{ $v('logo') ? '' : 'display:none' }}"></div>
                                    <div class="form-text text-muted re-upload-status">{{ trans('lang.rm_image_rule') }}</div>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rm_contact') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_email">{{ trans('lang.email') }}</label>
                                <div class="col-7"><input type="email" class="form-control" id="ra_email" name="email" maxlength="160" required value="{{ $v('email') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_phone">{{ trans('lang.phone') }}</label>
                                <div class="col-7">
                                    <input type="text" class="form-control" name="countryCode" maxlength="6" required placeholder="+237" style="width:90px;display:inline-block" value="{{ old('countryCode', $row['phone']['countryCode'] ?? '') }}">
                                    <input type="text" class="form-control" id="ra_phone" name="phoneNumber" maxlength="20" required style="width:calc(100% - 96px);display:inline-block" value="{{ old('phoneNumber', $row['phone']['phoneNumber'] ?? '') }}">
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_address">{{ trans('lang.address') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_address" name="address" maxlength="300" required value="{{ $v('address') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_city">{{ trans('lang.rm_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_city" name="city" maxlength="80" value="{{ $v('city') }}"></div>
                            </div>
                        </fieldset>
                        @if (!$row)
                        <fieldset>
                            <legend>{{ trans('lang.rm_login') }}</legend>
                            <div class="form-group row width-100"><div class="col-12 text-muted">{{ trans('lang.rm_login_help') }}</div></div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_first">{{ trans('lang.first_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_first" name="firstName" maxlength="60" required value="{{ old('firstName') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_last">{{ trans('lang.last_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ra_last" name="lastName" maxlength="60" value="{{ old('lastName') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_login">{{ trans('lang.rm_login_email') }}</label>
                                <div class="col-7"><input type="email" class="form-control" id="ra_login" name="loginEmail" maxlength="160" required autocomplete="off" value="{{ old('loginEmail') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_pass">{{ trans('lang.password') }}</label>
                                <div class="col-7"><input type="password" class="form-control" id="ra_pass" name="password" minlength="8" maxlength="64" required autocomplete="new-password"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_pass2">{{ trans('lang.confirm_password') }}</label>
                                <div class="col-7"><input type="password" class="form-control" id="ra_pass2" name="password_confirmation" minlength="8" maxlength="64" required autocomplete="new-password"></div>
                            </div>
                        </fieldset>
                        @endif
                        {{-- R10: Spideli's commission on each rental: the region's (Car Rental > Settings), or this company's own percentage --}}
                        <fieldset>
                            <legend>{{ trans('lang.rm_commission') }}</legend>
                            <div class="form-group row width-100"><div class="col-12 text-muted">{{ trans('lang.rm_commission_help') }}</div></div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ra_cmode">{{ trans('lang.commission_type') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="ra_cmode" name="commissionMode">
                                        <option value="region" {{ $cMode === 'region' ? 'selected' : '' }}>{{ trans('lang.rm_commission_region') }}</option>
                                        <option value="percentage" {{ $cMode === 'percentage' ? 'selected' : '' }}>{{ trans('lang.rm_commission_percentage') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row width-50" id="ra_cvalue_box" @if ($cMode === 'region') style="display:none" @endif>
                                <label class="col-3 control-label" for="ra_cvalue">{{ trans('lang.admin_commission') }}</label>
                                <div class="col-7"><div class="input-group"><input type="number" class="form-control" id="ra_cvalue" name="commissionValue" min="0" max="100" step="0.01" value="{{ $cValue }}"><div class="input-group-append"><span class="input-group-text">%</span></div></div></div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rm_company') }} {{ trans('lang.active_deactive') }}</legend>
                            <div class="form-group row width-50">
                                <div class="form-check width-100">
                                    <input type="checkbox" id="ra_active" name="isActive" value="1" {{ old('_token') ? (old('isActive') ? 'checked' : '') : (($row['isActive'] ?? true) !== false ? 'checked' : '') }}>
                                    <label class="col-3 control-label" for="ra_active">{{ trans('lang.active') }}</label>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="submit" class="btn btn-primary save-form-btn re-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ $row ? route('rm.companies.show', $row['id']) : route('rm.companies') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
@section('scripts')
@include('realestate._upload')
<script>
    $(document).on('change', '#ra_cmode', function () { $('#ra_cvalue_box').toggle($(this).val() !== 'region'); });
</script>
@endsection
