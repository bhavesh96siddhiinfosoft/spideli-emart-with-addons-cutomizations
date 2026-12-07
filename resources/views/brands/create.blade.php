@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.brand')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item"><a href="{!! route('brands') !!}">{{trans('lang.brand')}}</a></li>
                <li class="breadcrumb-item active">{{trans('lang.brand_create')}}</li>
            </ol>
        </div>
    </div>
    <div class="card-body">
        <div class="error_top"></div>
        <div class="row vendor_payout_create">
            <div class="vendor_payout_create-inner">
                <fieldset>
                    <legend>{{trans('lang.brand')}}</legend>
                    <div class="form-group row width-50">
                        <label class="col-3 control-label">{{trans('lang.title')}}</label>
                        <div class="col-7">
                            <input type="text" class="form-control title">
                        </div>
                    </div>
                    {{-- F43 (client, 7 Dec 2026): the brand's section is chosen here, not taken from the section selected in the header --}}
                    <div class="form-group row width-50">
                        <label class="col-3 control-label">{{ __('Section') }}<span class="required-field"></span></label>
                        <div class="col-7">
                            <select id="section_id" class="form-control"><option value="">{{ __('Choose the section') }}</option></select>
                            <div class="form-text text-muted">{{ __('The brand is shown only in this section (website, apps, product forms).') }}</div>
                        </div>
                    </div>
                    <div class="form-group row width-100">
                        <div class="form-check width-100">
                            <input type="checkbox" id="is_publish">
                            <label class="col-3 control-label" for="is_publish">{{trans('lang.is_publish')}}</label>
                        </div>
                    </div>
                    <div class="form-group row width-50">
                        <label class="col-3 control-label">{{trans('lang.photo')}}</label>
                        <input type="file" id="brand_image" class="col-7">
                        <div class="placeholder_img_thumb user_image"></div>
                        <div id="uploding_image" style="padding-left: 15px;"></div>
                    </div>
                </fieldset>
            </div>
        </div>
    </div>
    <div class="form-group col-12 text-center btm-btn">
        <button type="button" class="btn btn-primary  save-setting-btn"><i class="fa fa-save"></i>
            {{trans('lang.save')}}
        </button>
        <a href="{!! route('brands') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{trans('lang.cancel')}}</a>
    </div>
</div>
@endsection
@section('scripts')

<script type="text/javascript">

    var section_id = getCookie('section_id') || '';
    var database = firebase.firestore();
    // F43: the sections that sell products (e-commerce and delivery); the brand is shown only in the one chosen
    var BRAND_SECTION_FLAGS = ['ecommerce-service', 'delivery-service'];
    function loadBrandSections(selected) {
        return database.collection('sections').get().then(function (snap) {
            var rows = [];
            snap.docs.forEach(function (d) {
                var s = d.data() || {};
                if (BRAND_SECTION_FLAGS.indexOf(s.serviceTypeFlag) !== -1 || d.id === selected) {
                    rows.push({ id: d.id, name: s.name || d.id, flag: s.serviceTypeFlag || '' });
                }
            });
            rows.sort(function (a, b) { return (a.flag === 'ecommerce-service' ? 0 : 1) - (b.flag === 'ecommerce-service' ? 0 : 1) || String(a.name).localeCompare(String(b.name)); });
            var $s = $('#section_id');
            rows.forEach(function (r) { $s.append($('<option>').val(r.id).text(r.name)); });
            if (selected) { $s.val(selected); }
        });
    }
    loadBrandSections(section_id);   // starts on the section selected in the header

    var photo = "";
    var fileName = "";
    var storageRef = firebase.storage().ref('images');
    
    //upload image with compression
    $("#brand_image").resizeImg({
            callback: function (base64str) {
                var val = $('#brand_image').val().toLowerCase();
                var ext = val.split('.')[1];
                var docName = val.split('fakepath')[1];
                var filename = $('#brand_image').val().replace(/C:\\fakepath\\/i, '')
                var timestamp = Number(new Date());
                var filename = filename.split('.')[0] + "_" + timestamp + '.' + ext;
                fileName = filename;
                photo = base64str;
                $(".user_image").empty();
                $(".user_image").append('<img class="rounded" style="width:50px" src="' + photo + '" alt="image">');
                $("#brand_image").val('');
            }
        });
        $(".save-setting-btn").click(function () {
            var title = $(".title").val();
            var is_publish = false;
            if ($("#is_publish").is(':checked')) {
                is_publish = true;
            }
            if (title == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.title_error')}}</p>");
                window.scrollTo(0, 0);
            } else if(photo == '') { 
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.image_error')}}</p>");
                window.scrollTo(0, 0);
            } else if (!$('#section_id').val()) {   // F43
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append($('<p>').text(@json(__('Choose the section of this brand.'))));
                window.scrollTo(0, 0);
            }  else {
                var id = "<?php echo uniqid(); ?>";
                storeImageData().then(IMG => {
                    database.collection('brands').doc(id).set({
                        'title': title,
                        'photo': photo,
                        'id': id,
                        'is_publish': is_publish,
                        'sectionId': $('#section_id').val()   // F43: the section chosen in the form
                    }).then(function (result) {
                        window.location.href = '{{ route("brands")}}';
                    }).catch(function (error) {
                        $(".error_top").show();
                        $(".error_top").html("");
                        $(".error_top").append("<p>" + error + "</p>");
                    });
                }).catch(function (error) {
                    $(".error_top").show();
                    $(".error_top").html("");
                    $(".error_top").append("<p>" + error + "</p>");
                });
            }
        });
        async function storeImageData() {
            var newPhoto = '';
            try {
                photo = photo.replace(/^data:image\/[a-z]+;base64,/, "")
                var uploadTask = await storageRef.child(fileName).putString(photo, 'base64', { contentType: 'image/jpg' });
                var downloadURL = await uploadTask.ref.getDownloadURL();
                newPhoto = downloadURL;
                photo = downloadURL;
            } catch (error) {
                console.log("ERR ===", error);
            }
            return newPhoto;
        }
</script>
@endsection