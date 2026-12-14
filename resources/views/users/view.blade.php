@extends('layouts.app')

@section('content')

<div class="page-wrapper">
    <div class="container-fluid">
        <div class="admin-top-section pt-4"> 
            <div class="row">
                <div class="col-12">
                    <div class="d-flex top-title-section pb-4 justify-content-between">
                        <div class="d-flex top-title-left align-self-center">
                            <span class="icon mr-3"><img src="{{ asset('images/users.png') }}"></span>
                            <div class="top-title-breadcrumb"> 
                                <h3 class="mb-0 restaurantTitle">{{trans('lang.user_plural')}}</h3>
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{trans('lang.dashboard')}}</a></li>
                                    <li class="breadcrumb-item"><a href="{!! route('users') !!}">{{trans('lang.user_plural')}}</a></li>
                                    <li class="breadcrumb-item active">{{trans('lang.user_details')}}</li>
                                </ol>
                            </div>
                        </div>
                        <div class="d-flex top-title-right align-self-center">
                            <div class="card-header-right"> 
                                    <a href="javascript:void(0)" data-toggle="modal" data-target="#addWalletModal"class="btn-primary btn rounded-full add-wallate"><i class="mdi mdi-plus mr-2"></i>{{trans('lang.add_wallet_amount')}}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div> 
        </div>
        <div class="resttab-sec mb-4">  
            <div class="menu-tab">
                <ul>
                    <li class="active">
                        <a href="{{route('users.view',$id)}}"><i class="ri-list-indefinite"></i>{{trans('lang.tab_basic')}}</a>
                    </li>
                    <li>
                        <a href="{{route('orders')}}?userId={{$id}}"><i class="ri-shopping-bag-line"></i>{{trans('lang.tab_orders')}}</a>
                    </li>
                    <li>
                        <a href="{{route('users.walletstransaction',$id)}}"><i class="ri-wallet-line"></i>{{trans('lang.wallet_transaction')}}</a>
                    </li>
                </ul>
            </div>  
            <div class="row">
                <div class="col-md-3">
                    <div class="card card-box-with-icon bg--1">
                        <div class="card-body d-flex justify-content-between align-items-center">
                        <div class="card-box-with-content">
                            <h4 class="text-dark-2 mb-1 h4 total_orders" id="total_orders">00</h4>
                            <p class="mb-0 small text-dark-2">{{trans('lang.dashboard_total_orders')}}</p>
                        </div>
                            <span class="box-icon ab"><img src="{{ asset('images/active_restaurant.png') }}"></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-box-with-icon bg--3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                        <div class="card-box-with-content">
                            <h4 class="text-dark-2 mb-1 h4 wallet_balance" id="wallet_balance">$0.00</h4>
                            <p class="mb-0 small text-dark-2">{{trans('lang.wallet_Balance')}}</p>
                        </div>
                            <span class="box-icon ab"><img src="{{ asset('images/total_payment.png') }}"></span>
                        </div>
                    </div>
                </div>
            </div>   
        </div>
        <div class="restaurant_info-section">
            <div class="card border">
            <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                <div class="card-header-title">
                    <h3 class="text-dark-2 mb-0 h4">{{trans('lang.user_details')}}</h3>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="restaurant_info_left">
                            <div class="d-flex mb-1">
                                <div class="sis-img profile_image" id="profile_image">
                                </div>
                                <div class="sis-content pl-4">
                                    <ul class="p-0 info-list mb-0">
                                        <li class="d-flex align-items-center mb-2">
                                            <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.first_name')}}</label>
                                            <span class="user_name" id="user_name"></span>
                                        </li>
                                        <li class="d-flex align-items-center mb-2">
                                            <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.email')}}</label>
                                            <span class="email"></span>
                                        </li>
                                        <li class="d-flex align-items-center mb-2">
                                            <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.user_phone')}}</label>
                                            <span class="phone"></span>
                                        </li>
                                        <li class="d-flex align-items-center mb-2 mr-1">
                                            <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.wallet_Balance')}}</label>
                                            <span class="wallet_balance"> </span>
                                        </li>
                                      
                                    </ul>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.address')}}</label>
                                    <p><span class="address">{{trans('lang.address_line1')}}</span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="map-box">
                            <div class="mapouter" style="display:none;"><div class="gmap_canvas"><iframe class="gmap_iframe" width="100%" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" src="https://maps.google.com/maps?width=600&amp;height=225&amp;hl=en&amp;q=University of Oxford&amp;t=&amp;z=14&amp;ie=UTF8&amp;iwloc=B&amp;output=embed"></iframe><a href="https://sprunkiplay.com/">Sprunki Game</a></div><style>.mapouter{position:relative;text-align:right;width:100%;height:225px;}.gmap_canvas {overflow:hidden;background:none!important;width:100%;height:225px;}.gmap_iframe {height:225px!important;}</style></div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
        <!-- Business account - APP-SPEC-CUSTOMER-APP.md section 6. Hidden
             entirely for an ordinary customer, so the screen is unchanged for
             everyone who has not applied. -->
        <div class="restaurant_info-section mt-3" id="business_section" style="display:none;">
            <div class="card border">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom pb-3">
                    <div class="card-header-title">
                        <h3 class="text-dark-2 mb-0 h4">{{trans('lang.business_account_details')}}</h3>
                    </div>
                    <div class="card-header-right">
                        <span id="business_status_badge"></span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="p-0 info-list mb-0">
                                <li class="d-flex align-items-center mb-2">
                                    <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.business_account_company')}}</label>
                                    <span id="business_company"></span>
                                </li>
                                <li class="d-flex align-items-center mb-2">
                                    <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.business_account_registration')}}</label>
                                    <span id="business_registration"></span>
                                </li>
                                <li class="d-flex align-items-center mb-2">
                                    <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.business_account_submitted')}}</label>
                                    <span id="business_submitted"></span>
                                </li>
                                <li class="d-flex align-items-center mb-2" id="business_reason_row" style="display:none;">
                                    <label class="mb-0 font-wi font-semibold text-dark-2">{{trans('lang.business_account_reason')}}</label>
                                    <span id="business_reason"></span>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <label class="mb-2 font-wi font-semibold text-dark-2 d-block">{{trans('lang.business_account_document')}}</label>
                            <div id="business_document"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Carpool (OF3 a, as Poolmate's user page): the customer's carpool card, loaded from cp.customer; nothing
             shows for a customer who never used carpool. --}}
        @if (in_array('cp.rides', json_decode(session('user_permissions') ?? '[]', true) ?: []))
            @if (session('cp_ok'))<div class="alert alert-success mt-3">{{ session('cp_ok') }}</div>@endif
            @if (session('cp_error'))<div class="alert alert-danger mt-3">{{ session('cp_error') }}</div>@endif
            <div class="restaurant_info-section mt-3" id="cp_customer_card" data-url="{{ route('cp.customer', $id) }}"></div>
        @endif

        <div class="form-group col-12 text-center btm-btn">

            <a href="{!! route('users') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{trans('lang.cancel')}}</a>

        </div>
    </div>    
</div>

<div class="modal fade" id="addWalletModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered location_modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title locationModalTitle">{{trans('lang.add_wallet_amount')}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="">
                    <div class="form-row">
                        <div class="form-group row">
                            <div class="form-group row width-100">
                                <label class="col-12 control-label">{{trans('lang.amount')}}</label>
                                <div class="col-12">
                                    <input type="number" name="amount" class="form-control" id="amount">
                                    <div id="wallet_error" style="color:red"></div>
                                </div>
                            </div>
                            <div class="form-group row width-100">
                                <label class="col-12 control-label">{{trans('lang.note')}}</label>
                                <div class="col-12">
                                    <input type="text" name="note" class="form-control" id="note">
                                </div>
                            </div>
                            <div class="form-group row width-100">
                                <div id="user_account_not_found_error" class="align-items-center" style="color:red">
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary save-form-btn" id="add-wallet-btn">{{trans('submit')}}</a>
                    </button>
                    <button type="button" class="btn btn-primary" data-dismiss="modal"
                            aria-label="Close">{{trans('close')}}</a>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')

    <script type="text/javascript">

        var section_id = getCookie('section_id') || null;
        var id = "{{$id}}";
        var database = firebase.firestore();
        var ref = database.collection('users').where("id", "==", id);

        var photo = "";
        var placeholderImage = '';
        var placeholder = database.collection('settings').doc('placeHolderImage');

        placeholder.get().then(async function (snapshotsimage) {
            var placeholderImageData = snapshotsimage.data();
            placeholderImage = placeholderImageData.image;
        });
        var currency = database.collection('settings');

        var currentCurrency = '';
        var currencyAtRight = false;
        var decimal_degits = 0;

        var refCurrency = regionCurrencyRef();
        refCurrency.get().then(async function (snapshots) {
            var currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;

            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
            $(".currentCurrency").text(currencyData.symbol);
        });

        var email_templates = database.collection('email_templates').where('type', '==', 'wallet_topup');

        var emailTemplatesData = null;

        $(document).ready(async function () {

            jQuery("#data-table_processing").show();

            await email_templates.get().then(async function (snapshots) {
                emailTemplatesData = snapshots.docs[0].data();
            });

            ref.get().then(async function (snapshots) {
                if(snapshots.docs.length>0){
                var user = snapshots.docs[0].data();

                $(".user_name").text(user.firstName + ' ' + user.lastName).append(user.isDeleted ? spideliDeletedBadge() : spideliVerifiedBadge(spideliCustomerKycVerified(user)));

                renderBusinessAccount(user);

                if (user.hasOwnProperty('email') && user.email) {
                    $(".email").text(user.email);

                } else {
                    $('.email').html("");

                }

                if (user.hasOwnProperty('phoneNumber') && user.phoneNumber) {
                    $(".phone").text(user.phoneNumber);

                } else {
                    $('.phone').html("");

                }

                var wallet_balance = 0;

                if (user.hasOwnProperty('wallet_amount') && user.wallet_amount != null && !isNaN(user.wallet_amount)) {
                    wallet_balance = user.wallet_amount;
                }
                if (currencyAtRight) {
                    wallet_balance = parseFloat(wallet_balance).toFixed(decimal_degits) + "" + currentCurrency;
                } else {
                    wallet_balance = currentCurrency + "" + parseFloat(wallet_balance).toFixed(decimal_degits);
                }

                $('.wallet_balance').html(wallet_balance);

                var image = "";
                if (user.profilePictureURL) {
                    image = '<img width="100px" id="" height="auto" src="' + user.profilePictureURL + '" onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'">';
                } else {
                    image = '<img width="100px" id="" height="auto" src="' + placeholderImage + '">';
                }

                $('.profile_image').html(image);

                var address = '';
                if (user.hasOwnProperty('shippingAddress') && Array.isArray(user.shippingAddress)) {
                    shippingAddress = user.shippingAddress;
                    address += '<div id="append_list1" class="res-search-list row">';
                    
                    let defaultAddress = shippingAddress.find(a => a.isDefault === true);
                    if (defaultAddress && defaultAddress.location) {
                        let lat = defaultAddress.location.latitude;
                        let lng = defaultAddress.location.longitude;
                        let mapSrc = `https://maps.google.com/maps?width=600&height=225&hl=en&q=${lat},${lng}&t=&z=14&ie=UTF8&iwloc=B&output=embed`;
                        $(".mapouter").show();
                        $(".gmap_iframe").attr("src", mapSrc);
                    }else{
                        $(".mapouter").html("<p>No map available</p>");
                    }

                    shippingAddress.forEach((listval) => {
                        var defaultBtnHtml = '';
                        if (listval.isDefault == true) {
                            defaultBtnHtml = '<span class="badge badge-success ml-2 py-2 px-3" type="button" >Default</span>';
                        }
                        address = address + '<div class="transactions-list-wrap mt-4 col-md-6">';
                        address += '<div class="bg-white rounded-lg mb-3 transactions-list-view shadow-sm">';
                        address += '<div class="gold-members d-flex align-items-start transactions-list">';

                        address = address + '<div class="media transactions-list-left w-100">';
                        address = address + '<div class="media-body"><h6 class="date">' + spideliFormatAddress(listval) + '</h6>';

                        address = address + '<span class="badge badge-info py-2 px-3">' + listval.addressAs + '</span>' + defaultBtnHtml;
                        address += '</div></div>';
                        address = address + '</div> </div></div>';
                    });
                    address += '</div>';

                }
               
                if (address != "") {
                    $('.address').html(address);
                } else {

                    $('.address').html("<h5>{{trans('lang.not_mentioned')}}</h5>");
                }
            }else{
                $('.user_detail_div').html('<h5 class="text-danger text-center font-weight-bold">{{trans("lang.user_unknown_deleted")}}</h5>');
            }
                jQuery("#data-table_processing").hide();

            });

        });

        /* F60 (client, 14 Dec): one credit per click. The Submit button is locked at the first click and shows "Saving...";
         * it comes back only when the save fails. The balance is added with an atomic increment (two quick clicks can no
         * longer overwrite each other), and the window closes as soon as the money is credited, before the e-mail. */
        function spideliWalletBusy($btn, on) {
            if (on) {
                $btn.data('busy', true).data('label', $btn.data('label') || $btn.html()).prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>' + {!! json_encode(__('Saving…')) !!});
            } else {
                $btn.data('busy', false).prop('disabled', false).html($btn.data('label') || $btn.html());
            }
        }
        function spideliWalletCredited() {
            $('#addWalletModal').modal('hide');
            $('#wallet_credited_notice').remove();
            $('.page-wrapper .container-fluid').first().prepend('<div class="alert alert-success" id="wallet_credited_notice">' + {!! json_encode(__('Amount credited. The page refreshes in a moment.')) !!} + '</div>');
        }
        function spideliWalletFailed($btn) {
            spideliWalletBusy($btn, false);
            $('#wallet_error').text({!! json_encode(__('The amount could not be saved. Nothing was credited; try again.')) !!});
        }
        $("#add-wallet-btn").click(function () {
            var $walletBtn = $(this);   // F60
            if ($walletBtn.data('busy')) {
                return false;
            }
            var date = firebase.firestore.FieldValue.serverTimestamp();
            var amount = $('#amount').val();
            if (amount == '' || amount <= 0) {
                $('#wallet_error').text('{{trans("lang.add_wallet_amount_error")}}')
                return false;
            }

            var note = $('#note').val();
            spideliWalletBusy($walletBtn, true);
            database.collection('users').where('id', '==', id).get().then(async function (snapshot) {

                if (snapshot.docs.length > 0) {
                    var data = snapshot.docs[0].data();

                    var walletAmount = 0;
                    if (data.hasOwnProperty('wallet_amount') && !isNaN(data.wallet_amount) && data.wallet_amount != null) {
                        walletAmount = data.wallet_amount;

                    }

                    var newWalletAmount = parseFloat(walletAmount) + parseFloat(amount);

                    database.collection('users').doc(id).update({'wallet_amount': firebase.firestore.FieldValue.increment(parseFloat(amount))}).catch(function (err) { spideliWalletFailed($walletBtn); throw err; }).then(function (result) {
                        var tempId = database.collection("tmp").doc().id;
                        database.collection('wallet').doc(tempId).set({
                            'amount': parseFloat(amount),
                            'date': date,
                            'isTopUp': true,
                            'id': tempId,
                            'order_id': '',
                            'payment_method': 'Wallet',
                            'payment_status': 'success',
                            'user_id': id,
                            'note': note,
                            'transactionUser': "user",

                        }).catch(function (err) { spideliWalletFailed($walletBtn); throw err; }).then(async function (result) {
                            spideliWalletCredited();   // F60

                            if (currencyAtRight) {
                                amount = parseInt(amount).toFixed(decimal_degits) + "" + currentCurrency;
                                newWalletAmount = newWalletAmount.toFixed(decimal_degits) + "" + currentCurrency;
                            } else {
                                amount = currentCurrency + "" + parseInt(amount).toFixed(decimal_degits);
                                newWalletAmount = currentCurrency + "" + newWalletAmount.toFixed(decimal_degits);
                            }

                            var formattedDate = new Date();
                            var month = formattedDate.getMonth() + 1;
                            var day = formattedDate.getDate();
                            var year = formattedDate.getFullYear();

                            month = month < 10 ? '0' + month : month;
                            day = day < 10 ? '0' + day : day;

                            formattedDate = day + '-' + month + '-' + year;

                            var message = emailTemplatesData.message;
                            message = message.replace(/{username}/g, data.firstName + ' ' + data.lastName);
                            message = message.replace(/{date}/g, formattedDate);
                            message = message.replace(/{amount}/g, amount);
                            message = message.replace(/{paymentmethod}/g, 'Wallet');
                            message = message.replace(/{transactionid}/g, tempId);
                            message = message.replace(/{newwalletbalance}/g, newWalletAmount);

                            emailTemplatesData.message = message;

                            var url = "{{url('send-email')}}";
                            if(data.email != '' && data.email != null){
                            var sendEmailStatus = await sendEmail(url, emailTemplatesData.subject, emailTemplatesData.message, [data.email]);

                            if (sendEmailStatus) {
                                window.location.reload();
                            }
                        }else{
                            window.location.reload();
                        }
                        })
                    })
                } else {
                    $('#user_account_not_found_error').text('{{trans("lang.user_detail_not_found")}}'); spideliWalletBusy($walletBtn, false);
                }
            });

        });

        database.collection('vendor_orders').where('authorID', '==', id).where('section_id', '==', section_id).get().then(async function (orderSnapshots) {
            var paymentData = orderSnapshots.docs;
            $("#total_orders").text(paymentData.length);
        })


    </script>

<script>
    /* Business account - APP-SPEC-CUSTOMER-APP.md section 6. The section stays
     * hidden unless the customer actually applied, so nothing changes for an
     * ordinary customer. */
    function renderBusinessAccount(user) {
        var profile = user ? user.businessProfile : null;

        if (!profile || (user.accountType != 'business' && !profile.status)) {
            return;
        }

        var status = profile.status || 'pending';
        var badges = { approved: 'badge-success', rejected: 'badge-danger', pending: 'badge-warning' };
        var labels = {
            approved: "{{ trans('lang.business_account_status_approved') }}",
            rejected: "{{ trans('lang.business_account_status_rejected') }}",
            pending: "{{ trans('lang.business_account_status_pending') }}"
        };

        $('#business_status_badge').html('<span class="badge ' + (badges[status] || 'badge-warning') + '">' +
            (labels[status] || status) + '</span>');

        $('#business_company').text(profile.companyName || '-');
        $('#business_registration').text(profile.registrationNumber || '-');

        /* submittedAt is written by the app as an ISO string, not a Firestore
         * Timestamp. Both are handled. */
        var raw = profile.submittedAt;
        var when = 0;

        if (raw && typeof raw.toDate === 'function') {
            when = raw.toDate().getTime();
        } else if (raw) {
            var parsed = Date.parse(raw);
            when = isNaN(parsed) ? 0 : parsed;
        }

        $('#business_submitted').text(when ? new Date(when).toDateString() + ' ' + new Date(when).toLocaleTimeString('en-US') : '-');

        if (status == 'rejected' && profile.rejectionReason) {
            $('#business_reason').text(profile.rejectionReason);
            $('#business_reason_row').show();
        }

        if (profile.documentUrl) {
            /* Used as stored. encodeURI would re-encode the % in the
             * already-percent-encoded Storage path and turn %2F into %252F,
             * which 404s. */
            var docUrl = String(profile.documentUrl).replace(/&/g, '&amp;').replace(/"/g, '&quot;');

            $('#business_document').html('<a href="' + docUrl + '" target="_blank" rel="noopener noreferrer">' +
                '<img src="' + docUrl + '" class="rounded business-account-document" alt="document"></a>');
        } else {
            $('#business_document').text('-');
        }

        $('#business_section').show();
    }
</script>
@include('carpool._js')
<script>
    /* Carpool card (OF3 a): loaded after the page, empty for a customer who never used carpool. */
    (function () {
        var box = document.getElementById('cp_customer_card');
        if (!box) { return; }
        $.get(box.getAttribute('data-url')).done(function (html, status, xhr) {
            if (xhr.status === 200 && typeof html === 'string' && html.indexOf('id="cp_customer"') !== -1) {
                $(box).html(html);
            }
        });
    })();
</script>
@endsection
