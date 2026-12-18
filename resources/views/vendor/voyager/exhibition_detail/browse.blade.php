@extends('voyager::master')
@php  $landing=new App\ExhibitionDetail(); @endphp
@can('browse',$landing)
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>Exhibitions Detail
                </p>

{{--                <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">--}}
{{--                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>--}}
{{--                </a>--}}
            </div>
            <div class="col-md-6" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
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
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <ul class="nav nav-tabs" id="myTab">
                            <li class="active"><a data-toggle="tab" href="#pak">All</a></li>
                            <li class=""><a data-toggle="tab" href="#china">Pending Whatsapp Group</a></li>
                            <li class=""><a data-toggle="tab" href="#china1">Not Whatsapp Group</a></li>
                            <li class=""><a data-toggle="tab" href="#china2">Not Assign</a></li>
                            <li class=""><a data-toggle="tab" href="#china3">Assign</a></li>
                            <li class=""><a data-toggle="tab" href="#china4">Re Assign</a></li>

                        </ul>

                        <div class="tab-content">
                            <div id="pak" class="tab-pane fade in active">
                                @if(count($exhibitions)>0)
                                    @foreach($exhibitions as $row)
                                        @include('vendor.voyager.exhibition_detail.main')
                                    @endforeach
                                @endif

                                </div>
                                <div id="china" class="tab-pane fade">
                                    @if(count($group)>0)
                                        @foreach($group as $row)
                                            @include('vendor.voyager.exhibition_detail.main2')
                                        @endforeach
                                    @endif
                                </div>
                            <div id="china1" class="tab-pane fade">
                                    @if(count($no_group)>0)
                                        @foreach($no_group as $row)
                                            @include('vendor.voyager.exhibition_detail.main2')
                                        @endforeach
                                    @endif
                                </div>
                            <div id="china2" class="tab-pane fade">
                                    @if(count($not_assign)>0)
                                        @foreach($not_assign as $row)
                                            @include('vendor.voyager.exhibition_detail.main')
                                        @endforeach
                                    @endif
                                </div>      <div id="china3" class="tab-pane fade">
                                    @if(count($assign)>0)
                                        @foreach($assign as $row)
                                            @include('vendor.voyager.exhibition_detail.main')
                                        @endforeach
                                    @endif
                                </div>
                            <div id="china4" class="tab-pane fade">
                                    @if(count($reassign)>0)
                                        @php
                                        $assign_status_new=1;
                                        @endphp
                                        @foreach($reassign as $row)
                                            @include('vendor.voyager.exhibition_detail.main')
                                        @endforeach
                                    @php
                                        $assign_status_new=0;
                                    @endphp
                                    @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="proforma_invoice" style="display: none;">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong> Are you sure you want to Send This Bill For
                            Approval.

                        </h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12" style="margin-bottom: 4px"><h4 class="text-center"></h4></div>
                        </div>
                        <form action="{{url('admin/update_exhibition_detail')}}" method="post"
                              enctype="multipart/form-data">
                            {{csrf_field()}}
                            {{method_field('post')}}
                            <input type="hidden" id="exhi_detail_id" name="exhi_detail_id" value="">
                            <div class="row">
                                <div class="col-md-12">
                                    <label class="font-weight-bold">First Name</label>
                                    <input type="text" class="form-control" required id="f_name" name="f_name">
                                </div>

                                <div class="col-md-12">
                                    <label class="font-weight-bold">Last Name</label>
                                    <input type="text" class="form-control" id="l_name" name="l_name">
                                </div>

                                <div class="col-md-12">
                                    <label class="font-weight-bold">Email</label>
                                    <input type="email" class="form-control" required id="email" name="email">
                                </div>
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Phone</label>
                                    <input type="number" class="form-control" required id="mobile_no" name="mobile_no">
                                </div>
                                <div class="col-md-12">
                                    <label class="font-weight-bold">Address</label>
                                    <input type="text" class="form-control" required id="company_address"
                                           name="company_address">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                                <input type="submit" id="save" name="close" value="Submit" class="btn btn-primary">
                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan


<!-- Modal -->
<div id="statusChangeModal" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <form action="{{asset('admin/exhibition_detail/change_status')}}" method="post">
            @csrf
        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header " style="background: #0aacff">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title " style="color: white !important;">Are you Sure you want to Close this Lead?</h4>
            </div>
            <input type="hidden" name="id" id="status_id">
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-12">
                        <select name="status" class="form-control">
                            <option value="">Select Status</option>
                            @foreach($status as $s)
                                <option value="{{$s->id}}">{{$s->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer mt-5">
                <button type="submit" class="btn btn-primary">Change Status</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
        </form>

    </div>
</div>

@section('javascript')

    <script>

        $(document).ready(function () {
            $('a[data-toggle="tab"]').on('show.bs.tab', function (e) {
                localStorage.setItem('gen_req', $(e.target).attr('href'));
            });

            var activeTab = localStorage.getItem('gen_req');

            if (activeTab) {
                // $(activeTab).trigger('click')
                $('#myTab a[href="' + activeTab + '"]').tab('show');

            }
        })
        $(".sas").click(function () {
            // alert('as')
            $(this).closest('div').find('.as').toggle();
        });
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
            $('#status_form').submit(function (e){
                e.preventDefault();
                var formData = $(this).serialize();
                var id = $('#status_id').val();
                $.ajax({
                    type: 'POST',
                    data: formData,
                    url: 'http://127.0.0.1:8000/admin/exhibition_detail/change_status/'+id,
                    success:function(data) {
                        $('#statusChangeModal').modal('hide');
                        toastr.success(data);
                    }
                })
            })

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
