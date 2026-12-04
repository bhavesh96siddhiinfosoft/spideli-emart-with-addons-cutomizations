@extends('layouts.app')
@section('content')
	<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.document_verification')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{url('/dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.document_verification')}}</li>
            </ol>
        </div>
    </div>
        <div class="card-body">
      	  <div class="row vendor_payout_create">
            <div class="vendor_payout_create-inner">
              <fieldset>
                <legend>{{trans('lang.document_verification')}}</legend>
                    <div class="form-check width-100">
                      <input type="checkbox" class="form-check-inline" id="enable_store">
                        <label class="col-5 control-label" for="enable_store">{{ trans('lang.enable_document_verification_restaurant')}}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="enable_driver">
                        <label class="col-5 control-label"
                            for="enable_driver">{{ trans('lang.enable_document_verification_driver')}}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="enable_owner">
                        <label class="col-5 control-label"
                            for="enable_driver">{{ trans('lang.enable_document_verification_owner')}}</label>
                    </div>
              </fieldset>
              {{-- F39 (client, 4 Dec 2026): an account created with an e-mail and a password signs in only once its e-mail is verified --}}
              <fieldset id="email_verification_settings">
                <legend>{{ __('E-mail verification at sign-up') }}</legend>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="ev_customers">
                        <label class="col-5 control-label" for="ev_customers">{{ __('Customers (website and customer app)') }}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="ev_stores">
                        <label class="col-5 control-label" for="ev_stores">{{ __('Stores (store panel and store app)') }}</label>
                    </div>
                    <div class="form-check width-100">
                        <input type="checkbox" class="form-check-inline" id="ev_providers">
                        <label class="col-5 control-label" for="ev_providers">{{ __('Providers (provider panel and provider app)') }}</label>
                    </div>
                    <div class="form-text text-muted width-100">{{ __('Ticked: an account created with an e-mail and a password receives an e-mail from Firebase with a link, and can sign in only after clicking it. Accounts created before, by the admin, a store or a provider, or with Google, Apple or a phone number are not affected. The e-mail\'s text and sender are set in the Firebase console (Authentication > Templates).') }}</div>
              </fieldset>
            </div>
          </div>
          <div class="form-group col-12 text-center">
            <button type="button" class="btn btn-primary edit-setting-btn" ><i class="fa fa-save"></i> {{trans('lang.save')}}</button>
            <a href="{{url('/dashboard')}}" class="btn btn-default"><i class="fa fa-undo"></i>{{trans('lang.cancel')}}</a>
          </div>
        </div>
 @endsection
@section('scripts')
<script>
    var database = firebase.firestore();
    var ref = database.collection('settings').doc("document_verification_settings");
    $(document).ready(function(){
        jQuery("#data-table_processing").show();
        ref.get().then( async function(snapshots){
          var documentVerification = snapshots.data();
          if(documentVerification == undefined){
              database.collection('settings').doc('document_verification_settings').set({});
          }
          try{
              if(documentVerification.isDriverVerification){
                  $("#enable_driver").prop('checked',true);
              }
              if (documentVerification.isStoreVerification) {
                  $("#enable_store").prop('checked', true);
              }
              if (documentVerification.isOwnerVerification) {
                  $("#enable_owner").prop('checked', true);
              }
          }catch (error){
          }
          jQuery("#data-table_processing").hide();
        })
        // F39: settings/email_verification {customers, stores, providers}
        database.collection('settings').doc('email_verification').get().then(function (snap) {
            var ev = snap.exists ? (snap.data() || {}) : {};
            $('#ev_customers').prop('checked', ev.customers === true);
            $('#ev_stores').prop('checked', ev.stores === true);
            $('#ev_providers').prop('checked', ev.providers === true);
        });

        $(".edit-setting-btn").click(function(){
          var enableDriver = $("#enable_driver").is(":checked");
          var enableStore = $("#enable_store").is(":checked");
          var enableOwner = $("#enable_owner").is(":checked");
          database.collection('settings').doc("document_verification_settings").update({
              'isDriverVerification':enableDriver,
              'isStoreVerification':enableStore,
              'isOwnerVerification':enableOwner,
          }).then(function(result) {
              // F39: saved with the same button
              return database.collection('settings').doc('email_verification').set({
                  customers: $('#ev_customers').is(':checked'),
                  stores: $('#ev_stores').is(':checked'),
                  providers: $('#ev_providers').is(':checked'),
                  updatedAt: firebase.firestore.FieldValue.serverTimestamp()
              }, { merge: true });
          }).then(function(result) {
              window.location.href = '{{ url("settings/app/documentVerification")}}';
          });
        })
    })
</script>
@endsection
