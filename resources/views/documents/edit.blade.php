@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.document_plural')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item"><a href="{!! route('documents') !!}">{{trans('lang.document_plural')}}</a>
                </li>
                <li class="breadcrumb-item active">{{trans('lang.document_edit')}}</li>
            </ol>
        </div>
    </div>
    <div class="card-body">
        <div class="error_top" style="display:none"></div>
        <div class="row vendor_payout_create">
            <div class="vendor_payout_create-inner">
                <fieldset>
                    <legend>{{trans('lang.document_edit')}}</legend>
                    <div class="form-group row width-50">
                        <label class="col-3 control-label">{{trans('lang.title')}}</label>
                        <div class="col-7">
                            <input type="text" type="text" class="form-control title">
                            <div class="form-text text-muted">{{ trans("lang.document_title_help") }}</div>
                        </div>
                    </div>
                    <div class="form-group row width-50">
                        <label class="col-3 control-label">{{trans('lang.document_for')}}</label>
                        <div class="col-7">
                            <select id="document_for" class="form-control">
                                <option value="vendor">{{trans('lang.document_vendor')}}</option>
                                <option value="driver">{{trans('lang.document_driver')}}</option>
                                <option value="owner">{{trans('lang.document_owner')}}</option>
                                <option value="provider">{{trans('lang.document_provider')}}</option>
                                <option value="worker">{{trans('lang.document_worker')}}</option>
                                {{-- PARCEL-MANAGEMENT-FLOW 3.3: the driver app asks cab and
                                     rental drivers for "vehicle" documents too. --}}
                                <option value="vehicle">{{trans('lang.document_vehicle')}}</option>
                                {{-- Carpool (second client document): customers who publish or book carpool rides --}}
                                <option value="carpool">{{trans('lang.document_carpool')}}</option>
                                {{-- Commodities (client's answer 1, 16 Dec): customers who post or answer offers and needs --}}
                                <option value="commodities">{{trans('lang.document_commodities')}}</option>
                                <option value="travel">{{trans('lang.document_travel')}}</option>
                                <option value="rental">{{trans('lang.document_rental')}}</option>
                            </select>
                            <div class="form-text text-muted">{{ trans("lang.select_document_for") }}
                            </div>
                        </div>
                    </div>
                    <div class="form-group row width-50">
                        <div class="form-check">
                            <input type="checkbox" class="frontside" id="frontside">
                            <label class="col-3 control-label" for="frontside">{{trans('lang.frontside')}}</label>
                        </div>
                    </div>
                    <div class="form-group row width-50">
                        <div class="form-check">
                            <input type="checkbox" class="backside" id="backside">
                            <label class="col-3 control-label" for="backside">{{trans('lang.backside')}}</label>
                        </div>
                    </div>
                    <div class="form-group row width-50">
                        <div class="form-check">
                            <input type="checkbox" class="enable" id="enable">
                            <label class="col-3 control-label" for="enable">{{trans('lang.enable')}}</label>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>
    </div>
    <div class="form-group col-12 text-center btm-btn">
        <button type="button" class="btn btn-primary edit-setting-btn"><i class="fa fa-save"></i> {{
            trans('lang.save')}}
        </button>
        <a href="{!! route('documents') !!}" class="btn btn-default"><i
                class="fa fa-undo"></i>{{trans('lang.cancel')}}</a>
    </div>
</div>
</div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/bootstrap-datepicker.min.js') }}"></script>
<link href="{{ asset('css/bootstrap-datepicker.min.css') }}" rel="stylesheet">
<script>
    var database = firebase.firestore();
    var id = "{{$id}}";
    var ref = database.collection('documents').where('id', '==', id);
    var alldriver = database.collection('users').where('role', '==', 'driver');
    var allvendor = database.collection('users').where('role', '==', 'vendor');
    var enableFront = false;
    var enableBack = false;
    var enableOneDoc = true;
    $(document).ready(function () {
        jQuery("#data-table_processing").show();
        ref.get().then(async function (snapshot) {
            var data = snapshot.docs[0].data();
            $(".title").val(data.title);
            $("#document_for").val(data.type);
            if (data.enable) {
                $(".enable").prop("checked", true);
            }
            if (data.frontSide) {
                enableFront = true;
                $(".frontside").prop("checked", true);
            }
            if (data.backSide) {
                enableBack = true;
                $(".backside").prop("checked", true);
            }
            jQuery("#data-table_processing").hide();
        })
        $(".edit-setting-btn").click(async function () {
            var title = $(".title").val();
            var document_for = $("#document_for").val();
            var isEnabled = $(".enable").is(":checked");
            await database.collection('documents').where('type', '==', document_for).where('enable', '==', true).get().then(async function (snapshot) {
                if (snapshot.docs.length == 1 && isEnabled == false) {
                    enableOneDoc = false;
                }
            });
            var forntend = $(".frontside").is(":checked");
            if (forntend == true && enableFront == false) {
                await updateDocumentStatus('frontImage');
            }
            var backend = $(".backside").is(":checked");
            if (backend == true && enableBack == false) {
                await updateDocumentStatus('backImage');
            }
            if (title == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.document_title_help')}}</p>");
                window.scrollTo(0, 0);
                return;
            } else if (enableOneDoc == false) {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans("lang.atleast_one_document_should_enable")}}</p>");
                window.scrollTo(0, 0);
                return;
            } else if (forntend == false && backend == false) {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.check_atleast_one_side_of_document_from_front_or_back')}}</p>");
                window.scrollTo(0, 0);
                return;
            }
            else {
                jQuery("#data-table_processing").show();
                database.collection('documents').doc(id).update({
                    'title': title,
                    'type': document_for,
                    'frontSide': forntend,
                    'backSide': backend,
                    'enable': isEnabled,
                    'id': id,
                }).then(async function (result) {
                    /* Re-check the holders of this document type: changing or
                     * disabling a document changes who is fully verified. */
                    var target = documentTargetFor(document_for);
                    var enableDocIds = await getDocId(document_for);
                    var holders = target.query ? await target.query.get() : { docs: [] };
                    if (holders.docs.length > 0) {
                        await userDocVerification(enableDocIds, holders);
                    }
                    jQuery("#data-table_processing").hide();
                    window.location.href = '{{ route("documents")}}';
                });
            }
        });
    });
    async function updateDocumentStatus(documentSide) {
        var document_for = $("#document_for").val();
        await database.collection('documents_verify').where('type','==',document_for).get().then(async function (snapshot) {
            const updatePromises = snapshot.docs.map(async listval => {
                var data = listval.data();
                var docArray = data.documents;
                if (Array.isArray(docArray)) {
                    var updatedArray = data.documents.map(doc => {
                        if (doc.hasOwnProperty(documentSide) && ((documentSide === 'frontImage') ? doc.frontImage !== '' : doc.backImage !== '')) {
                            return doc; // Return the doc unchanged if the condition is met
                        } else {
                            return (doc.documentId === id) ? { ...doc, status: 'pending' } : doc; // Update status if documentId matches
                        }
                    });
                    await database.collection('documents_verify').doc(data.id).update({ 'documents': updatedArray });
                } else {
                    console.log('data.documents is not an array for document ID: ' + listval.id);
                }
            });
            await Promise.all(updatePromises);
        })
    }

    /* Where each document type's holders live, and what to update when their
     * documents are all approved. Workers are not users - they sit in their own
     * collection - so the target collection is part of the mapping rather than
     * assumed. */
    function documentTargetFor(type) {
        if (type == 'driver') {
            return {collection: 'users', query: database.collection('users').where('role', '==', 'driver'), activates: true};
        }
        if (type == 'owner') {
            return {collection: 'users', query: database.collection('users').where('role', '==', 'driver').where('isOwner', '==', true), activates: false};
        }
        if (type == 'provider') {
            return {collection: 'users', query: database.collection('users').where('role', '==', 'provider'), activates: false};
        }
        /* Vehicle documents belong to cab / rental drivers, on top of their
         * driver documents. Their status is worked out per driver (the driver
         * document screen, and the apps), so no bulk re-check runs for them. */
        if (type == 'vehicle') {
            return {collection: 'users', query: null, activates: false};
        }
        /* Carpool: as in Poolmate any customer may publish and book once approved; the approval is
         * carpoolDocumentVerify (true approved, false pending), kept apart from isDocumentVerify (the green badge,
         * point 111). A new required document puts the approved ones back to pending. */
        if (type == 'carpool') {
            return {collection: 'users', query: database.collection('users').where('carpoolDocumentVerify', '==', true), activates: false, field: 'carpoolDocumentVerify'};
        }
        /* Commodities: the same, with commoditiesDocumentVerify (C1: a customer posts once approved). */
        if (type == 'commodities') {
            return {collection: 'users', query: database.collection('users').where('commoditiesDocumentVerify', '==', true), activates: false, field: 'commoditiesDocumentVerify'};
        }
        /* Travel (user, 22 Dec): a transport company's owner (its login); all approved = travelDocumentVerify. The company itself
         * is approved by Spideli on its page (Travel > Transport companies), once every one is approved. */
        if (type == 'travel') {
            return {collection: 'users', query: database.collection('users').where('travelDocumentVerify', '==', true), activates: false, field: 'travelDocumentVerify'};
        }
        /* Car Rental (point 79, R2): a rental company's owner (its login); all approved = rentalDocumentVerify (as Travel). */
        if (type == 'rental') {
            return {collection: 'users', query: database.collection('users').where('rentalDocumentVerify', '==', true), activates: false, field: 'rentalDocumentVerify'};
        }
        if (type == 'worker') {
            return {collection: 'providers_workers', query: database.collection('providers_workers'), activates: false};
        }
        return {collection: 'users', query: database.collection('users').where('role', '==', 'vendor'), activates: false};
    }

    async function getDocId(type) {
        var enableDocIds = [];
        await database.collection('documents').where('type', '==', type).where('enable', "==", true).get().then(async function (snapshots) {
            await snapshots.forEach((doc) => {
                enableDocIds.push(doc.data().id);
            });
        });
        return enableDocIds;
    }
    async function userDocVerification(enableDocIds, snapshots) {
        var isCompleted = false;
        var document_for = $("#document_for").val();
        var target = documentTargetFor(document_for);

        /* Writes the verified flag to whichever collection holds this type.
         * Only drivers are activated or deactivated by their documents; the
         * other types keep their active state under the admin's control. */
        async function markVerified(holderId, verified) {
            var payload = {};
            payload[target.field || 'isDocumentVerify'] = verified;
            /* 13 Oct, client: documents never switch a driver ONLINE -
               isActive is the driver's own switch. Losing verification still
               takes them offline. */
            if (target.activates && !verified) {
                payload.isActive = false;
            }
            await database.collection(target.collection).doc(holderId).update(payload);
        }

        await Promise.all(snapshots.docs.map(async (holder) => {
            await database.collection('documents_verify').doc(holder.id).get().then(async function (docrefSnapshot) {
                var data = docrefSnapshot.data();
                if (data && data.documents && data.documents.length > 0) {
                    var approved = data.documents
                        .filter(function (doc) { return doc.status == 'approved'; })
                        .map(function (doc) { return doc.documentId; });

                    /* Verified only when every enabled document is approved. */
                    var allApproved = enableDocIds.every(function (docId) {
                        return approved.indexOf(docId) !== -1;
                    });
                    await markVerified(holder.id, allApproved);
                } else {
                    await markVerified(holder.id, false);
                }
            });
            isCompleted = true;
        }));
        return isCompleted;
    }
</script>
@endsection
