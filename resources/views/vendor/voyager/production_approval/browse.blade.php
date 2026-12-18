@extends('voyager::master')

@php  $expensehead=new App\Production(); @endphp
@can('browse',$expensehead)

@section('page_header')
    <style>
        .table {
            min-height: 20vh;
        }
        .tooltiptext {
            visibility: hidden;
            width: 206px;
            background-color: black;
            padding: 5px;
            font-weight: bolder;
            color: white;
            text-align: center;
            border-radius: 6px;
            padding: 5px 0;
            position: absolute;
            z-index: 1;
            margin-left: -124px;
            margin-top: 24px;
            text-transform: capitalize;
        }

        .toolmain:hover .tooltiptext {
            visibility: visible;
        }
    </style>

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-upload"></i>
                   Production Approval
                </p>

                {{--                <a href="{{url('admin/pdfs/create')}}" class="btn btn-success btn-add-new">--}}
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
                @endif   @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif

                @if ($message = Session::get('danger'))
                    <div class="alert alert-danger alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>


        {{--@include('voyager::partials.bulk-delete')--}}

        {{--<a href="" class="btn btn-primary">--}}
        {{--<i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span>--}}
        {{--</a>--}}

        {{--@include('voyager::multilingual.language-selector')--}}
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">


                        <div class="table-responsive">
                            @php
                                $filter=$complete;
                            @endphp
                            <table id="example" class="table table-hover">
                                <thead>
                                <tr>


                                    <th>
                                        ID
                                    </th>
                                    <th>
                                        Invoice ID
                                    </th>
                                    <th>
                                        Customer Name
                                    </th>
                                    <th>
                                        Sale Representative
                                    </th>
                                    <th>
                                        Job Name
                                    </th>
                                    <th>
                                        Designer Name
                                    </th>
                                    <th>
                                        URL
                                    </th>
                                    <th>
                                        Remarks
                                    </th>

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(@$complete)
                                    @foreach($complete as $dt)
                                        <tr id="myTable"
                                            class="{{str_replace(" ","",@$dt->designer->name)}} {{str_replace(" ","",@$dt->sale->name)}}">


                                            @if($dt->name=="testing job")
                                                @php
                                                    $data=$dt->logs->wherein('status',['revision','file_upload','created']);
                                                    $check=timeDifference(@$data[0]->created_at,$data[1]->created_at);
                                                @endphp

                                            @endif


                                            <td>
                                                {{$dt->id}}


                                            </td>
                                            <td>
                                                {{$dt->invoice_id}}


                                            </td>
                                            @php
                                                $img=json_decode($dt->file);

                                            @endphp

                                            {{--@dd($img[0]->original_name)--}}

                                            <td>
                                                {{@$dt->customer->company_name}}
                                            </td>
                                            <td>
                                                {{@$dt->sale->name}}
                                            </td>
                                            <td>
                                                {{$dt->name}}
                                            </td>
                                                <td>
                                                    {{@$dt->designer->name}}
                                                </td>

                                                <td>
                                                    <a href="https://approve.print247.us/approve-pdf?id={{"198".$dt->id."587"}}"><i class="fa-solid fa-external-link"></i></a> &nbsp;
                                                    <a class="copyLink" style="cursor: pointer !important;" data-action="https://approve.print247.us/approve-pdf?id={{198 . $dt->id . 587}}"><i class="fas fa-clipboard"></i>Copy Link</a>
                                                </td>


                                                <td>
                                                    <div  class="toolmain" >Remarks
                                                        <span class="tooltiptext">{{$dt->remarks}}</span>
                                                    </div>



                                            </td>

                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                    {{--                 --}}
                                                    {{--                                            <a href='{{url("admin/expense-heads/{$expense_heads->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
                                                    {{--                                                <i class="voyager-eye"></i> <span>View</span>--}}
                                                    {{--                                            </a>--}}
                                                    {{--@dd($dt->status)--}}

                                                    <select class="form-control changestatus" name="changestatus" style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                                                        <option value="">Please Select</option>
                                                        <option data-id="{{$dt->id}}" value="2" >Approve</option>
                                                        <option data-id="{{$dt->id}}" value="0" >Deny</option>
                                                    </select>


                                                </div>

                                            </td>
                                        </tr>                                                @endforeach
                                @endif
                                </tbody>
                            </table>
                        </div>


                    </div>

                </div>
            </div>
        </div>
    </div>
    </div>
    <input type="hidden" id="admincheck" value="{{Auth::user()->hasRole('admin')}}">
    <!-- Modal -->
    <div class="modal fade" id="fileUploadModal" role="dialog">
        <div class="modal-dialog modal-lg">

            <!-- Modal content-->
            <div class="modal-content">

                <form id="uploadFileForm" method="post">
                    @csrf
                <div class="modal-header">
{{--                    <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
                    <h4 class="modal-title">Upload File</h4>
                </div>
                <div class="modal-body">
                    <div class="col-md-12 fire" id="fire" data-dir="productions">
                        <label class="font-weight-bold col-md-5">File: </label>
                        <div class="progress  col-md-6 prog_set" id="">
                            <progress style="width: 100%; margin-top: 0px;" value="0" max="100" id="progressBar"></progress>
                        </div>
                        <input id="po_attachment" type="file" max="1"
                               class="form-control firebase-upload-file" name="" >
                        <!-- Paste input field (like WhatsApp) -->
                        <input type="text" class="form-control file-text-input"
                            placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                            autocomplete="off">
                        <input type="hidden" name="file" id="upic0" class="image-url-input" required>
                        <input type="hidden" name="type" value="2">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success" >Submit</button>
                </div>

                </form>
            </div>

        </div>
    </div>

    <div class="modal fade" id="upload_server" role="dialog">
        <div class="modal-dialog modal-lg">

            <!-- Modal content-->
            <div class="modal-content" id="upload_server_content" >


            </div>

        </div>
    </div>

@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')


    <script>

        $('.copyLink').click(function() {
            const dataAction = $(this).data('action');

            navigator.clipboard.writeText(dataAction)
                .then(function() {
                    console.log('data-action copied successfully!');
                })
                .catch(function(error) {
                    console.error('Failed to copy data-action:', error);
                });
        });

    </script>
    <script>











        $(document).on('change', '.changestatus', function () {
            var selection = $(this).find('option:selected');

            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus=$(this).val();
            if(newStatus==""){
                alert("Please Select Status");
            }else {
                if (confirm("Are you sure you want to proceed?")) {
                    // User clicked "OK"
                    // Perform the desired action

                    $.ajax({
                        url: '/admin/production-approvals/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                        },
                        success: function (response) {
                            // return response
                            // Handle success response
                            window.location.href = "https://erp.print247.us/admin/production-approvals";
                        },
                        error: function (xhr, status, error) {
                            // Handle error response
                            window.location.href = "https://erp.print247.us/admin/production-approvals";
                        }
                    });
                } else {
                    $(this).val("");
                    // User clicked "Cancel"
                    // Perform any necessary cleanup or handle the cancellation
                    console.log("Cancel clicked");
                }
            }



        });
        function myFunction(copyText) {
            window.location.href=copyText;
            // Get the text field
            // var copyText = $(this).find;


            // Select the text field
            // copyText.select();
            // copyText.setSelectionRange(0, 99999); // For mobile devices

            // Copy the text inside the text field
            navigator.clipboard.writeText(copyText);

            // Alert the copied text
            //  alert("Copied the text: " + copyText.value);
            toastr.success('Copied to clip board')
        }

        $(document).ready(function () {
            $('.table').DataTable({
                // "order": false
                "order": [[0, "desc"]],
                "pageLength": 10
                // "order": [[ 1, "asc" ]]
            });
        });
        $(document).ready(function () {
            $('.all').click(function () {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    $('.designermain').prop('checked', true)

                } else {
                    $('.designermain').prop('checked', false)
                }
                show1();

            });
            $('.all2').click(function () {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    $('.salesmain').prop('checked', true)
                } else {
                    $('.salesmain').prop('checked', false)
                }
                show2();


            })
            $('.check_status').click(function () {
                $('.all').prop('checked', false)
                show1();

                console.log('ok check');
            });
            $('.check_status2').click(function () {
                $('.all').prop('checked', false)
                show2();


            })
        });
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })

        function show1() {
            $('.check_status2').prop('checked', false);
            $('.check_status').each(function (index) {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).show();
                    console.log("show " + name)

                } else {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).hide();
                    console.log("hide " + name)
                }
            });
        }

        function show2() {
            $('.check_status').prop('checked', false);
            $('.check_status2').each(function (index) {
                var thischeck = $(this).prop('checked')

                if (thischeck == true) {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).show();
                    console.log("show " + name)

                } else {
                    var name = $(this).attr('name');
                    name = name.replace(' ', '');
                    $(this).closest('.tab-pane').find('.' + name).hide();
                    console.log("hide " + name)
                }
            });
        }

        $(document).on('click','.file_upload_btn',function (){
            var id = $(this).data('id');
            var url = "/admin/pdf/upload-file/"+id;
            $('#uploadFileForm').attr('action',url);
            $('#fileUploadModal').modal();
        })

        $(document).on('click', '.upload-server', function() {
            // let encryptedID;
            var is_admin=$('#admincheck').val();

            var id = $(this).data('id');
            var randomPrefix = generateRandomNumber();
            var modifiedID = randomPrefix.toString() + id.toString() + randomPrefix.toString();
            var encryptedID = encryptNumber(parseInt(modifiedID));
            console.log(encryptedID)
            if(is_admin==1){
                encryptedID=encryptedID+'7689'
            }else {
                encryptedID=encryptedID+'5148'
            }
            console.log(encryptedID)

            var url = 'http://upload.print247.us?token=' + encryptedID;

            // Replace "https://" with "http://"
            url = url.replace("https://", "http://");

            window.open(url, '_blank');
        });
        function generateRandomNumber() {
            return Math.floor(1000 + Math.random() * 9000);
        }


        function encryptNumber(number) {
            return number * 66;
        }


    </script>
    <script type="text/javascript"
            href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('.table').DataTable({
                // "order": false
                "order": [[0, "desc"]],
                "pageLength": 25
                // "order": [[ 1, "asc" ]]
            });
        });

        function myFunction(copyText) {
            // Get the text field
            // var copyText = $(this).find;


            // Select the text field
            // copyText.select();
            // copyText.setSelectionRange(0, 99999); // For mobile devices

            // Copy the text inside the text field
            navigator.clipboard.writeText(copyText);

            // Alert the copied text
            //  alert("Copied the text: " + copyText.value);
            toastr.success('Copied to clip board')
        }


@stop
