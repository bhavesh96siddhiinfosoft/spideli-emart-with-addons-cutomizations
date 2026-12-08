@extends('layouts.app')
{{-- Real Estate > Owners > create / edit (laid out like the Owner form). A new owner gets a Spideli customer account (its
     login for the website and the app), or the existing customer with that e-mail is made an owner. Editing never changes
     the e-mail nor the login. The documents are uploaded and approved on the owner's page. --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($row) { return old($k, $row[$k] ?? $d); };
    $title = $row ? trans('lang.re_owner_edit') : trans('lang.re_owner_create');
    $secSel = old('sectionId', $row['sectionId'] ?? $currentSection);
    $regSel = old('regionId', $row['regionId'] ?? '');
    $first = old('firstName', $row['firstName'] ?? trim(explode(' ', (string)($row['fullName'] ?? ''), 2)[0]));
    $last = old('lastName', $row['lastName'] ?? trim(explode(' ', (string)($row['fullName'] ?? ''), 2)[1] ?? ''));
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.all_owners') => route('re.owners')]])
    <form method="POST" action="{{ $row ? route('re.owners.update', $row['id']) : route('re.owners.store') }}" id="reOwnerForm" autocomplete="off">
        @csrf
        <div>
            <div class="card-body">
                <div class="row vendor_payout_create">
                    <div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.re_owner_details') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_first">{{ trans('lang.first_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ro_first" name="firstName" maxlength="60" required value="{{ $first }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_last">{{ trans('lang.last_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ro_last" name="lastName" maxlength="60" value="{{ $last }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_email">{{ trans('lang.email') }}</label>
                                <div class="col-7">
                                    @if ($row)
                                        <input type="email" class="form-control" id="ro_email" value="{{ $row['email'] ?? '' }}" disabled>
                                        <div class="form-text text-muted">{{ trans('lang.re_owner_email_fixed') }}</div>
                                    @else
                                        <input type="email" class="form-control" id="ro_email" name="email" maxlength="160" required autocomplete="off" value="{{ old('email') }}">
                                        <div class="form-text text-muted">{{ trans('lang.re_owner_email_help') }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_phone">{{ trans('lang.phone') }}</label>
                                <div class="col-7">
                                    <input type="text" class="form-control" name="countryCode" maxlength="6" required placeholder="+237" style="width:90px;display:inline-block" value="{{ old('countryCode', $row['phone']['countryCode'] ?? '') }}">
                                    <input type="text" class="form-control" id="ro_phone" name="phoneNumber" maxlength="20" required style="width:calc(100% - 96px);display:inline-block" value="{{ old('phoneNumber', $row['phone']['phoneNumber'] ?? '') }}">
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_address">{{ trans('lang.address') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ro_address" name="address" maxlength="300" value="{{ $v('address') }}"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_city">{{ trans('lang.re_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ro_city" name="city" maxlength="80" value="{{ $v('city') }}"></div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_owner_service') }}</legend>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_section">{{ trans('lang.section') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="ro_section" name="sectionId" required>
                                        <option value="">{{ trans('lang.re_choose') }}</option>
                                        @foreach ($sections as $id => $name)
                                            <option value="{{ $id }}" {{ $secSel === $id ? 'selected' : '' }}>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                    @if (!$sections)<div class="form-text text-danger">{{ trans('lang.re_no_section') }}</div>@endif
                                </div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_region">{{ trans('lang.re_region') }}</label>
                                <div class="col-7">
                                    <select class="form-control" id="ro_region" name="regionId" required>
                                        <option value="">{{ trans('lang.re_choose') }}</option>
                                        @foreach ($regions as $id => $r)
                                            <option value="{{ $id }}" {{ $regSel === $id ? 'selected' : '' }}>{{ $r['name'] ?? $id }}{{ !empty($r['currency']) ? ' (' . $r['currency'] . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                        @if (!$row)
                        <fieldset>
                            <legend>{{ trans('lang.re_owner_login') }}</legend>
                            <div class="form-group row width-100"><div class="col-12 text-muted">{{ trans('lang.re_owner_login_help') }}</div></div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_pass">{{ trans('lang.password') }}</label>
                                <div class="col-7"><input type="password" class="form-control" id="ro_pass" name="password" minlength="8" maxlength="64" autocomplete="new-password"></div>
                            </div>
                            <div class="form-group row width-50">
                                <label class="col-3 control-label" for="ro_pass2">{{ trans('lang.confirm_password') }}</label>
                                <div class="col-7"><input type="password" class="form-control" id="ro_pass2" name="password_confirmation" minlength="8" maxlength="64" autocomplete="new-password"></div>
                            </div>
                        </fieldset>
                        @endif
                        <fieldset>
                            <legend>{{ trans('lang.re_documents') }}</legend>
                            <div class="form-group row width-100"><div class="col-12 text-muted">{{ $row ? trans('lang.re_owner_docs_on_page') : trans('lang.re_owner_docs_after') }}</div></div>
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group col-12 text-center btm-btn">
            <button type="submit" class="btn btn-primary save-form-btn re-save-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            <a href="{{ $row ? route('re.owners.show', $row['id']) : route('re.owners') }}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
