@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.menu_items')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item active">{{trans('lang.menu_items')}}</li>
            </ol>
        </div>
        <div>
        </div>
    </div>
    <div class="container-fluid">
       <div class="admin-top-section"> 
        <div class="row">
            <div class="col-12">
                <div class="d-flex top-title-section pb-4 justify-content-between">
                    <div class="d-flex top-title-left align-self-center">
                        <span class="icon mr-3"><img src="{{ asset('images/banner.png') }}"></span>
                        <h3 class="mb-0">{{trans('lang.menu_items')}}</h3>
                        <span class="counter ml-3 total_count"></span>
                    </div>
                </div>
            </div>
        </div> 
       </div>
       <div class="table-list">
       <div class="row">
           <div class="col-12">
               <div class="card border">
                 <div class="card-header d-flex justify-content-between align-items-center border-0">
                   <div class="card-header-title">
                    <h3 class="text-dark-2 mb-2 h4">{{trans('lang.menu_items')}}</h3>
                    <p class="mb-0 text-dark-2">{{trans('lang.menu_items_table_text')}}</p>
                   </div>
                   <div class="card-header-right d-flex align-items-center">
                    <div class="card-header-btn mr-3"> 
                        <a class="btn-primary btn rounded-full" href="{!! route('banners.create') !!}"><i class="mdi mdi-plus mr-2"></i>{{trans('lang.menu_items_create')}}</a>
                     </div>
                   </div>                
                 </div>
                 <div class="card-body">
                         <div class="table-responsive m-t-10">
                         <table id="example24" class="display nowrap table table-hover table-striped table-bordered table table-striped" cellspacing="0" width="100%">
                                <thead>
                                    <tr>
                                    <?php if (in_array('banners.delete', json_decode(@session('user_permissions'),true))) { ?>
                                        <th class="delete-all"><input type="checkbox" id="is_active"><label
                                                    class="col-3 control-label" for="is_active"
                                            ><a id="deleteAll" class="do_not_delete"
                                                href="javascript:void(0)"><i
                                                            class="fa fa-trash"></i> {{trans('lang.all')}}</a></label></th>
                                        <?php }?>
                                        <th>{{trans('lang.banner_info')}}</th>
                                        <th>{{trans('lang.section')}}</th>
                                        <th>{{trans('lang.banner_position')}}</th>
                                        <th>{{trans('lang.item_publish')}}</th>
                                        <th>{{trans('lang.actions')}}</th>
                                    </tr>
                                </thead>
                                <tbody id="append_vendors">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')

<script type="text/javascript">

    var section_id = getCookie('section_id') || '';
    var user_permissions = '<?php echo @session('user_permissions') ?>';
    user_permissions = Object.values(JSON.parse(user_permissions));
    var checkDeletePermission = false;
    if ($.inArray('banners.delete', user_permissions) >= 0) {
            checkDeletePermission = true;
    }
    var database = firebase.firestore();
    var offest = 1;
     var pagesize = 10;
    var end = null;
    var endarray = [];
    var start = null;
    var user_number = [];
    var refData = database.collection('banner_items');

    /* With a section chosen in the header, the list shows that section's banners
     * and also the Spideli Finance ones (F7), which belong to no store section:
     * the Finance home screen ("finance") and the Tontine / Loan / Investment sections. */
    async function bannerQuery() {
        if (!section_id) {
            return refData;
        }
        var ids = [section_id, 'finance'];
        try {
            var fin = await database.collection('sections').where('serviceTypeFlag', 'in', ['tontine-service', 'loan-service', 'investment-service']).get();
            fin.docs.forEach(function (d) { if (ids.indexOf(d.id) < 0) { ids.push(d.id); } });
        } catch (e) {
            console.log('finance sections', e);
        }
        return refData.where('sectionId', 'in', ids);
    }
    
    var append_list = '';
    var placeholderImage = '';
    var placeholder = database.collection('settings').doc('placeHolderImage');
    placeholder.get().then(async function (snapshotsimage) {
        var placeholderImageData = snapshotsimage.data();
        placeholderImage = placeholderImageData.image;
    })
    
    $(document).ready(function () {
            jQuery("#data-table_processing").show();
            append_list = document.getElementById('append_vendors');
            append_list.innerHTML = '';
            bannerQuery().then(function (q) { return q.get(); }).then(async function (snapshots) {
                html = '';
                html = await buildHTML(snapshots);
                 $(function () {
                                $('[data-toggle="tooltip"]').tooltip();
                            });
                jQuery("#data-table_processing").hide();
                if (html != '') {
                    append_list.innerHTML = html;
                    start = snapshots.docs[snapshots.docs.length - 1];
                    endarray.push(snapshots.docs[0]);
                    if (snapshots.docs.length < pagesize) {
                        jQuery("#data-table_paginate").hide();
                    }
                }
                var table =  $('#example24').DataTable({
                order: [],
                columnDefs: [{
                         targets: (checkDeletePermission==true) ? 4 : 3,
                         type: 'date',
                        render: function(data) {
                            return data;
                        }
                    },
                    {orderable: false, targets: (checkDeletePermission==true) ? [0,4, 5] : [0,3,4]},
                ],
                order: (checkDeletePermission==true) ? [1,"asc"] : [0,"asc"],
                "language": datatableLang,
                responsive: true,
            });
            table.on('search.dt', function() {
                var filteredCount = table.rows({ search: 'applied' }).count();
                $('.total_count').text(filteredCount);  // Update count
            });
            });
    })
    async function buildHTML(snapshots) {
        var html = '';
        if (snapshots.docs.length > 0) {
            $('.total_count').text(snapshots.docs.length); 
        }
        else
        {
            $('.total_count').text(0); 
        }
        await Promise.all(snapshots.docs.map(async (listval) => {
            var val = listval.data();
            var getData = await getListData(val);
            html += getData;
        }));
        return html;
    }
    async function getListData(val) {
        var html = '';
        var number = [];
        var count = 0;
            html = html + '<tr>';
            newdate = '';
            var id = val.id;
            var route1 = '{{route("banners.edit",":id")}}';
            route1 = route1.replace(':id', id);
            if(checkDeletePermission){
                html = html + '<td class="delete-all"><input type="checkbox" id="is_open_' + id + '" class="is_open" dataId="' + id + '" style="width:30px;"><label class="col-3 control-label"\n' +
                'for="is_open_' + id + '" ></label></td>';
            }
            if (val.photo != '') {
                html = html + '<td><img alt="" width="100%" style="width:70px;height:70px;" src="' + val.photo + '" alt="image" onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'"><a class="left_space" href="'+route1+'">'+val.title+'</a></td>';
            } else {
                html = html + '<td><img alt="" width="100%" style="width:70px;height:70px;" src="' + placeholderImage + '" alt="image"><a class="left_space" href="'+route1+'">'+val.title+'</a></td>';
            }
            /* The position's name, not its stored value (bottom_up, ...). */
            var positionNames = {
                top: {!! json_encode(trans('lang.top')) !!}, middle: {!! json_encode(trans('lang.middle')) !!}, bottom: {!! json_encode(trans('lang.bottom')) !!},
                bottom_up: {!! json_encode(trans('lang.banner_position_bottom_up')) !!}, bottom_right: {!! json_encode(trans('lang.banner_position_bottom_right')) !!},
                bottom_left: {!! json_encode(trans('lang.banner_position_bottom_left')) !!}, bottom_down: {!! json_encode(trans('lang.banner_position_bottom_down')) !!}
            };
            var sectionName = '';
            if(val.sectionId != null && val.sectionId != ""){
                sectionName = await getSectionName(val.sectionId);
            }
            html = html + '<td>' + $('<div></div>').text(sectionName || '—').html() + '</td>';   // F7: which screen the banner is for
            var allPositions = Array.isArray(val.positions) && val.positions.length ? val.positions : [val.position || 'top'];   // F82
            html=html+'<td>'+$('<div></div>').text(allPositions.map(function (p) { return positionNames[p] || p; }).join(', ')).html()+'</td>';
            
            if (val.is_publish) {
              html = html + '<td><label class="switch"><input type="checkbox" checked id="' + val.id + '" name="isSwitch"><span class="slider round"></span></label></td>';
            } else {
              html = html + '<td><label class="switch"><input type="checkbox" id="' + val.id + '" name="isSwitch"><span class="slider round"></span></label></td>';
            }
            html = html + '<td><span class="action-btn"><a href="' + route1 + '" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>';
            if(checkDeletePermission){
                html=html+'<a id="' + val.id + '" name="vendor-delete" class="delete-btn" href="javascript:void(0)" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a></span>';
            }
            html=html+'</td>';
            html = html + '</tr>';
            count = count + 1;
            return html;
    }
    $(document).on("click","input[name='isSwitch']",function(e){
        var ischeck=$(this).is(':checked');
        var id=this.id;
        if(ischeck){
            database.collection('banner_items').doc(id).update({'is_publish': true}).then(function (result) {
            });
        }else{
            database.collection('banner_items').doc(id).update({'is_publish': false}).then(function (result) {
            });
        }
    });
    async function getSectionName(sectionId) {
        if (sectionId == 'finance') {   // F7: the Finance home screen
            return {!! json_encode(trans('lang.spideli_finance') . ' - ' . trans('lang.finance_home_screen')) !!};
        }
        try {
            var refData = await database.collection('sections').doc(sectionId).get();
            var data = refData.data();
            if (!data) {
                return '';
            }
            var fin = ['tontine-service', 'loan-service', 'investment-service'].indexOf(data.serviceTypeFlag) >= 0;
            return fin ? {!! json_encode(trans('lang.spideli_finance')) !!} + ' - ' + data.name : data.name;
        } catch (e) {
            return '';
        }
    }
    $("#is_active").click(function () {
        $("#example24 .is_open").prop('checked', $(this).prop('checked'));
    });
    $("#deleteAll").click(function () {
        if ($('#example24 .is_open:checked').length) {
            if (confirm("{{trans('lang.selected_delete_alert')}}")) {
                jQuery("#data-table_processing").show();
                $('#example24 .is_open:checked').each(async function () {
                    var dataId = $(this).attr('dataId');
                    await deleteDocumentWithImage('banner_items',dataId,'photo');
                    window.location.reload();
                });
            }
        } else {
            alert("{{trans('lang.select_delete_alert')}}");
        }
    });
    $(document).on("click", "a[name='vendor-delete']", async function (e) {
        var id = this.id;
        await deleteDocumentWithImage('banner_items',id,'photo');
        window.location.reload();
    });
</script>
@endsection
