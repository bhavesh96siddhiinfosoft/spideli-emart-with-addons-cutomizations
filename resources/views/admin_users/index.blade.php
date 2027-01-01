@extends('layouts.app')

@section('content')

<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.admin_plural')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item active">{{trans('lang.admin_table')}}</li>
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
                        <span class="icon mr-3"><img src="{{ asset('images/admin.png') }}"></span>
                        <h3 class="mb-0">{{trans('lang.admin_plural')}}</h3>
                        <span class="counter ml-3 total_count">{{ $users->count() }}</span>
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
                    <h3 class="text-dark-2 mb-2 h4">{{trans('lang.admin_table')}}</h3>
                    <p class="mb-0 text-dark-2">{{trans('lang.admin_table_text')}}</p>
                   </div>
                   <div class="card-header-right d-flex align-items-center">
                    <div class="card-header-btn mr-3">                     
                        <a class="btn-primary btn rounded-full" href="{!! route('admin.users.create') !!}"><i class="mdi mdi-plus mr-2"></i>{{trans('lang.create_admin')}}</a>
                     </div>
                   </div>                
                 </div>
                 <div class="card-body">
                    {{-- F83: two-step sign-in (Google Authenticator) --}}
                    @php $tfaCanEdit = in_array('admin.users.update', json_decode(@session('user_permissions'), true) ?: []); @endphp
                    @if (session('tfa_notice'))
                        <div class="alert alert-info">{{ session('tfa_notice') }}</div>
                    @endif
                    @foreach ($errors->get('required') as $message)
                        <div class="alert alert-danger">{{ $message }}</div>
                    @endforeach
                    @if ($tfaCanEdit)
                        <form method="POST" action="{{ route('admin.users.two-factor.required') }}" class="border rounded p-3 mb-3 d-flex flex-wrap align-items-center">
                            @csrf
                            <input type="hidden" name="required" value="{{ $twoFactorRequired ? 0 : 1 }}">
                            <div class="mr-3">
                                <strong>{{ trans('lang.tfa_required_label') }}:</strong>
                                <span class="badge {{ $twoFactorRequired ? 'badge-success' : 'badge-secondary' }}">{{ $twoFactorRequired ? trans('lang.tfa_yes') : trans('lang.tfa_no') }}</span>
                                <div class="text-muted small">{{ trans('lang.tfa_required_help') }}</div>
                            </div>
                            <button type="submit" class="btn btn-sm {{ $twoFactorRequired ? 'btn-outline-secondary' : 'btn-primary' }} ml-auto"
                                    onclick="return confirm({{ json_encode(trans($twoFactorRequired ? 'lang.tfa_required_off_confirm' : 'lang.tfa_required_on_confirm')) }});">
                                {{ $twoFactorRequired ? trans('lang.tfa_required_turn_off') : trans('lang.tfa_required_turn_on') }}</button>
                        </form>
                    @endif
                         <div class="table-responsive m-t-10">
                            <table id="adminTable"
                                   class="display nowrap table table-hover table-striped table-bordered table table-striped"
                                   cellspacing="0" width="100%">
                                <thead>
                                <tr>
                                    <?php if (in_array('admin.users.delete', json_decode(@session('user_permissions'),true))) { ?>
                                    <th class="delete-all"><input type="checkbox" id="is_active"><label class="col-3 control-label" for="is_active"><a id="deleteAll"
                                    class="do_not_delete" href="javascript:void(0)"><i class="mdi mdi-delete"></i> {{trans('lang.all')}}</a></label></th>
                                    <?php } ?>
                                    <th>{{trans('lang.name')}}</th>
                                    <th>{{trans('lang.email')}}</th>
                                    <th>{{trans('lang.role')}}</th>
                                    <th>{{trans('lang.tfa_column')}}</th>
                                    <th>{{trans('lang.actions')}}</th>
                                </tr>
                                </thead>  
                                <tbody id="append_list1">
                                    @foreach($users as $user)
                                    <tr>
                                        <?php if (in_array('admin.users.delete', json_decode(@session('user_permissions'),true))) { ?>

                                            <td class="delete-all"><input type="checkbox" id="is_open_{{$user->id}}"
                                                    class="is_open" dataid="{{$user->id}}"><label
                                                    class="col-3 control-label" for="is_open_{{$user->id}}"></label>
                                            </td>
                                        <?php } ?>
                                        <td>
                                            <a href="{{route('admin.users.edit', ['id' => $user->id])}}">{{
                                                $user->name}}</a>
                                        </td>

                                        <td>
                                            {{ $user->email }}
                                        </td>

                                        <td>
                                            {{ $user->roleName}}
                                        </td>

                                        <td>
                                            @if (\App\Support\TwoFactor::enabled($user))
                                                <span class="badge badge-success">{{ trans('lang.tfa_on') }}</span>
                                                @if ($tfaCanEdit)
                                                    <form method="POST" action="{{ route('admin.users.two-factor.reset', ['id' => $user->id]) }}" class="d-inline"
                                                          onsubmit="return confirm({{ json_encode(trans('lang.tfa_reset_confirm', ['name' => $user->name])) }});">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link btn-sm p-0 ml-1">{{ trans('lang.tfa_reset') }}</button>
                                                    </form>
                                                @endif
                                            @else
                                                <span class="badge badge-secondary">{{ trans('lang.tfa_off') }}</span>
                                            @endif
                                        </td>

                                        <td><span class="action-btn">
                                            <a href="{{route('admin.users.edit', ['id' => $user->id])}}" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.edit') }}"><i
                                                    class="mdi mdi-lead-pencil"></i></a>
                                            @if($user->id != 1)
                                            @if(in_array('role.delete', json_decode(@session('user_permissions'),true)))

                                            <a href="{{route('admin.users.delete', ['id' => $user->id])}}" class="delete-btn" data-toggle="tooltip" data-bs-original-title="{{ trans('lang.delete') }}"><i
                                                    class="mdi mdi-delete"></i></a>
                                            @endif
                                            @endif
                                        </span></td>
                                    </tr>
                                    @endforeach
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
    var user_permissions = '<?php echo @session('user_permissions') ?>';

    user_permissions = Object.values(JSON.parse(user_permissions));

    var checkDeletePermission = false;

    if ($.inArray('admin.users.delete', user_permissions) >= 0) {
            checkDeletePermission = true;
    }
   
    const table = $('#adminTable').DataTable({
        order: [],
        columnDefs: [
            { orderable: false, targets: (checkDeletePermission==true) ? [0, 5] : [4] },   // F83: + the two-step column

        ],
        "language": datatableLang,
        responsive: true
    });
    table.on('search.dt', function() {
        var filteredCount = table.rows({ search: 'applied' }).count();
        $('.total_count').text(filteredCount);  // Update count
    });

    $("#is_active").click(function () {
        $("#adminTable .is_open").prop('checked', $(this).prop('checked'));

    });

    $("#deleteAll").click(function () {
        if ($('#adminTable .is_open:checked').length) {
            if (confirm('{{trans('lang.are_you_sure_want_to_delete_selected_data')}}')) {
                var arrayUsers = [];
                $('#adminTable .is_open:checked').each(function () {
                    var dataId = $(this).attr('dataId');
                    arrayUsers.push(dataId);

                });

                arrayUsers = JSON.stringify(arrayUsers);
                var url = "{{url('admin-users/delete', 'id')}}";
                url = spideliRouteWithId(url, arrayUsers);

                $(this).attr('href', url);
            }
        } else {
            alert('{{trans('lang.please_select_any_one_record')}}');
        }
    });

</script>


@endsection