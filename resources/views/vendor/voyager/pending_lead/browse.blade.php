@extends('voyager::master')
@php  $landing=new App\PendingLead(); @endphp
@can('browse',$landing)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>Pending Lead
                    </p>

                    {{--                <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">--}}
                    {{--                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>--}}
                    {{--                </a>--}}
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">
{{--                            <ul class="nav nav-tabs" id="myTab">--}}
{{--                                <li class="active"><a data-toggle="tab" href="#pak">Complete</a></li>--}}
{{--                                <li class=""><a data-toggle="tab" href="#china">InComplete</a></li>--}}

{{--                            </ul>--}}

                            <div class="tab-content">
                                <div id="pak" class="tab-pane fade in active">
                                    <div class="table-responsive">

                                        <div id="accordion">


                                            @if(@$datas)
                                                @if(count($datas)>0)
                                                    @foreach ($datas as $key=>$data)

                                                        <div id="collapse{{$key}}" class="collapse in"
                                                             aria-labelledby="heading{{$key}}" data-parent="#accordion">
                                                            <div class="card-body">
                                                                <div class="row">
                                                                    <div class="col-md-12" style="margin: 20px">
                                                                        <table id="example"
                                                                               class="table table-hover tableexample">
                                                                            <thead>
                                                                            <tr role="row">
                                                                                <th>
                                                                                    id
                                                                                </th>
                                                                                <th>
                                                                                    Name
                                                                                </th>
                                                                                <th>
                                                                                    User Name
                                                                                </th>
                                                                                <th>
                                                                                    Exhibitions
                                                                                </th>
                                                                                <th>
                                                                                    Email
                                                                                </th>
                                                                                <th>
                                                                                    Phone
                                                                                </th>
                                                                                <th>
                                                                                    Whatsapp
                                                                                </th>
                                                                                <th>
                                                                                    Address
                                                                                </th>
                                                                                <th>
                                                                                    Front
                                                                                </th>
                                                                                <th>
                                                                                    Back
                                                                                </th>
                                                                                <th>
                                                                                    Assign
                                                                                </th>
                                                                                <th width="100px">
                                                                                    Last Follow Up
                                                                                </th>

                                                                                <th>
                                                                                    Status
                                                                                </th>
                                                                                <th>
                                                                                    Action
                                                                                </th>

                                                                            </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                            @foreach($data as $row)

                                                                                <tr id="myTable">
                                                                                    <td>
                                                                                        {{$row->id}}
                                                                                    </td>
                                                                                    <td>
                                                                                        {{$row->name}}
                                                                                    </td>
                                                                                    <td>
                                                                                        <img
                                                                                            src="{{asset('/storage/'.@$row->user_name->avatar)}}"
                                                                                            style="margin-top: 20px"
                                                                                            width="50px">
                                                                                        <br>
                                                                                        {{@$row->user_name->name}}
                                                                                    </td>
                                                                                    <td>
                                                                                        {{@$row->head->name}}

                                                                                        {{--                                                ({{date_format(strtotime($row->from),"d-m-Y")}}) - ({{date_format(strtotime($row->end),"d-m-Y")}})--}}
                                                                                    </td>
                                                                                    <td>
                                                                                        {{$row->email}}


                                                                                    </td>
                                                                                    <td>
                                                                                        {{($row->mobile_no)}}
                                                                                    </td>
                                                                                    <td>
                                                                                        {{($row->whatsApp_no)}}
                                                                                    </td>

                                                                                    <td>
                                                                                        {{($row->company_address)}}
                                                                                    </td>
                                                                                    <td>
                                                                                        @if($row->front_img_url!=null)

                                                                                            <img
                                                                                                src="{{asset($row->front_img_url)}}"
                                                                                                style="width: 125px;height: 100px">
                                                                                        @else
                                                                                            <img
                                                                                                src="https://erp.print247.us/storage/no.jpg"
                                                                                                style="width: 125px;">

                                                                                        @endif
                                                                                    </td>
                                                                                    <td>
                                                                                        @if($row->back_img_url!=null)
                                                                                            <img
                                                                                                src="{{asset($row->back_img_url)}}"
                                                                                                style="width: 125px;height: 100px">
                                                                                        @else
                                                                                            <img
                                                                                                src="https://erp.print247.us/storage/no.jpg"
                                                                                                style="width: 125px;">

                                                                                        @endif
                                                                                    </td>
                                                                                    <td>
                                                                                        @if($row->assign_id!=null)
                                                                                            <img
                                                                                                src="{{asset('/storage/'.@$row->assign_names->avatar)}}"
                                                                                                style="margin-top: 20px"
                                                                                                width="50px">
                                                                                            <br>

                                                                                        @endif
                                                                                        {{($row->assign_name)}}

                                                                                    </td>
                                                                                    <td>
                                                                                        {{substr(@$row->logs->value,0,50)}}

                                                                                    </td>
                                                                                    <td>
                                                                                        @if($row->status==4 || $row->status==5)
                                                                                            {{$row->status_name->name}}
                                                                                        @endif

                                                                                    </td>

                                                                                    <td>
                                                                                            <button type="button" class="change_status btn btn-info btn-sm" data-id="{{$row->id}}"
                                                                                                    data-status="{{$row->status}}" data-toggle="modal" data-target="#statusChangeModal">Status</button>
                                                                                    </td>
                                                                                </tr>

                                                                            @endforeach
                                                                            </tbody>
                                                                        </table>


                                                                        {{--                                    @dd(@$data)--}}


                                                                    </div>
                                                                </div>

                                                            </div>

                                                        </div>

                                                        {{-- {{dd($user)}} --}}

                                                    @endforeach
                                                @endif
                                            @endif
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan


<!-- Modal -->
<div id="statusChangeModal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <form action="{{asset('admin/pending_lead/change_status')}}" method="post">
            @csrf
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header " style="background: #0aacff">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title " style="color: white !important;">Are you Sure you want to Close this Lead?</h4>
                </div>
                <input type="hidden" name="id" id="status_id">
                <div class="modal-footer mt-5">
                    <button type="submit" class="btn btn-primary">Yes Change, Status</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </form>

    </div>
</div>

@section('javascript')

    <script>

        // $(document).ready(function () {
        //     $('a[data-toggle="tab"]').on('show.bs.tab', function (e) {
        //         localStorage.setItem('gen_req', $(e.target).attr('href'));
        //     });
        //
        //     var activeTab = localStorage.getItem('gen_req');
        //
        //     if (activeTab) {
        //         // $(activeTab).trigger('click')
        //         $('#myTab a[href="' + activeTab + '"]').tab('show');
        //
        //     }
        // })
        // $(".sas").click(function () {
        //     // alert('as')
        //     $(this).closest('div').find('.as').toggle();
        // });
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('.tableexample').DataTable({
                // "order": false
                "order": [[0, "desc"]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            });
            $('.change_status').click(function (){
                var id = $(this).data('id');
                $('#status_id').val(id);
            });


        });
        $('#proforma_invoice').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var f_name = button.data('f_name'); // Extract info from data-* attributes
            var l_name = button.data('l_name'); // Extract info from data-* attributes
            var company_address = button.data('company_address'); // Extract info from data-* attributes
            var mobile_no = button.data('mobile_no'); // Extract info from data-* attributes
            var email = button.data('email'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Update this');
            modal.find('.modal-body #exhi_detail_id').val(id);
            modal.find('.modal-body #email').val(email);
            modal.find('.modal-body #f_name').val(f_name);
            modal.find('.modal-body #l_name').val(l_name);
            modal.find('.modal-body #company_address').val(company_address);
            modal.find('.modal-body #mobile_no').val(mobile_no);
        });
    </script>

@stop
