@extends('voyager::master')

@php  @$UsShipmentTracking=App\Models\ShippingLabel::first(); @endphp
@can('browse',@$UsShipmentTracking)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-9" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-news"></i>
                         Shipping Label
                    </p>
                @can('add',@$UsShipmentTracking)
                        <a  href="{{url('/admin/shipping-labels/create')}}" class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>Add Shipping Label</span>
                        </a>

                @endcan


            </div>
            <div class="col-md-3" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>

    </div>
    <div class="modal fade" id="createModal" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header" style="background-color:#62cd71;color:#fff;">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" ><i class="voyager-person"></i>&nbsp;Select Customer</h4>
                </div>
                <div class="modal-footer" style="text-align: left;">

                    <form action="{{url('admin/job-cards/create')}}" method="get">

                        <div class="row" style="margin-bottom: 10px" id="">
                            <div class="col-md-12">
                                <label for="customer_id" class="font-weight-bold">Customers: <span class="color">*</span></label>
                                <select name="customer_id" required id="customer_id" class="form-control select2">
                                    <option value="">Select One:</option>
{{--                                    @foreach($customers as $customer)--}}
{{--                                        <option value="{{$customer->id}}">{{$customer->company_name}}</option>--}}
{{--                                    @endforeach--}}
                                </select>
                            </div>
                        </div>
                        <div class="row" style="margin-bottom: 20px">
                            <div class="col-md-12">
                                <label for="combination_id">Combinations</label>
                                <select name="combination_id" required id="combination_id" class="form-control select2">
                                    <option value="">Select Customer</option>
                                </select>
                            </div>
                        </div>


                        <button type="submit" class="btn btn-default pull-right" style="background-color:#62cd71 ; color:#fff; ">Go!</button>
                                                <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                    </form>
                </div>
            </div>

        </div>
    </div>
@stop


@section('content')
    <style>
        body {font-family: Arial;}

        /* Style the tab */
        .tab {
            overflow: hidden;
            border: 1px solid #ccc;
            background-color: #f1f1f1;
        }

        /* Style the buttons inside the tab */
        .tab button {
            background-color: inherit;
            float: left;
            border: none;
            outline: none;
            cursor: pointer;
            padding: 14px 16px;
            transition: 0.3s;
            font-size: 17px;
        }

        /* Change background color of buttons on hover */
        .tab button:hover {
            background-color: #ddd;
        }

        /* Create an active/current tablink class */
        .tab button.active {
            background-color: #ccc;
        }

        /* Style the tab content */
        .tabcontent {
            display: none;
            padding: 6px 12px;
            border: 1px solid #ccc;
            border-top: none;
        }

        /* Style the close button */
        .topright {
            float: right;
            cursor: pointer;
            font-size: 28px;
        }

        .topright:hover {color: red;}
        .row>[class*=col-] {
            margin-bottom: 0px;
        }
        .voyager .nav-tabs>li.active>a:hover {
            background-color: #f4f4f4;
            color: #62a8ea;
        }
    </style>
    <div class="page-content browse container-fluid">


        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">


                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th style="width: 85px;">
                                        #
                                    </th>
                                    <th>
                                        Company  Name
                                    </th>
                                    <th>
                                        Product Name
                                    </th>
                                    <th>
                                        Sku Number
                                    </th>
                                    <th>
                                        Quantity
                                    </th>


                                    <th  >
                                        Total Box
                                    </th>

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($data)>0)
                                    @foreach($data as $shipment)
                                        <tr id="myTable">

                                            <td>

                                                <p style="font-weight: bold">{{$shipment->id}}</p>
                                            </td>

                                            <td>

                                                {{@$shipment->customer->company_name}}

                                            </td>
                                            <td>

                                                {{(@$shipment->product_name)}}

                                            </td>
                                            <td>
                                                <span style="font-size: 15px; font-weight: bolder">
                                                    {{$shipment->sku_number}}
                                                </span>
                                            </td>

                                            <td>
                                                {{@$shipment->total_quantity}}
                                            </td>

                                            <td>
                                              <h4 class="text-capitalize text-success font-weight-bold">{{$shipment->total_box}}</h4>

                                            </td>

                                            <td class="no-sort no-click text-right" id="bread-actions">
                                                <div class="btn-toolbar">

{{--                                                    <a href='{{url("admin/us-shipment-tracking/{$shipment->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-eye"></i> <span>View</span>--}}
{{--                                                    </a>--}}
                                                    <a href="{{asset('admin/shipping-labels/'.$shipment->id)}}" class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-eyes"></i> <span>View</span>
                                                    </a>
                                                    <a href="{{asset('admin/shipping-labels/'.$shipment->id.'/edit')}}" class="btn btn-info pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-edit"></i> <span>Edit</span>
                                                    </a>
                                                </div>

                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                                </tbody>
                            </table>
                        </div>

                        <div class="pull-left">
                            <div role="status" class="show-res" aria-live="polite"></div>
                        </div>
                        <div class="pull-right">

                        </div>

                    </div>
                </div>
            </div>
        </div>


        <div class="modal fade" id="edit" style="display: none;">
            <div class="modal-dialog  modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">×</span></button>
                        <h4 class="modal-title alert alert-danger" style="margin-bottom: 0px">Update Price</h4>
                    </div>
                    <div class="modal-body" style="padding-top: 0px">
                        <form action="{{url('admin/label-jobcard/complete')}}" method="post">
                            {{csrf_field()}}

                            <input type="hidden" name="id" id="id" value="">

                            <div class="row">
                                <div class="col-md-6">
                                    <h4><u>Origin</u></h4>
                                    <h5 id="origin"></h5>
                                </div>
                                <div class="col-md-6">
                                    <h4><u>Destination</u></h4>
                                    <h5 id="destination"></h5>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <h4><u>Status Detail</u></h4>
                                    <h5>Address : <span id="status_address"></span></h5>
                                    <h5>Status : <span id="status"></span></h5>
                                    <h5>Description : <span id="status_desp"></span></h5>
                                    <h5>Remarks : <span id="status_remark"></span></h5>
                                </div>
                                <div class="col-md-6">
                                    <h4><u>Material Detail</u></h4>
                                    <h5>TotalNumberOfPieces : <span id="total_pices"></span></h5>

                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <h2>Shipment Tracking History</h2>
                                    <table class="table table-bordered">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Address</th>
                                            <th>Description</th>
                                            <th>Time</th>
                                            <th>Pieces</th>
                                        </tr>
                                        </thead>
                                        <tbody id="acc_table">

                                        </tbody>
                                    </table>
                                </div>
                            </div>




                            <div class="modal-footer">

                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>


    </div>

@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan


@section('javascript')


    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

    <script>
        $('#edit').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id') ;// Extract info from data-* attributes
            var tracking_number = button.data('tracking_number'); // Extract info from data-* attributes
            var item_detail = button.data('item_detail'); // Extract info from data-* attributes
            var company_name = button.data('company_name'); // Extract info from data-* attributes

            var text= 'Tracking Number: '+ tracking_number +'\r\n Customer Name: '+ company_name  ;

            var modal = $(this);
            modal.find('.modal-title').html(text.replace("\n", "<br>"));
            modal.find('.modal-body #id').val(id);

            $.ajax({
                url: public_var+'/admin/us-shipment-tracking-number/'+tracking_number,
                type: 'GET',
                async: false,
                success: function (response){
                    var origin=$('#origin');
                    var destination=$('#destination');
                    var status_address=$('#status_address');
                    var status=$('#status');
                    var status_desp= $('#status_desp');
                    var status_remark=$('#status_remark');
                    var total_pices=$('#total_pices');
                    origin.empty();
                    origin.text(response.origin.address.addressLocality);
                    destination.text(response.destination.address.addressLocality);
                    status_address.text(response.status.location.address.addressLocality);
                    status.text(response.status.status);
                    status_desp.text(response.status.description);

                    status_remark.empty();
                    status_remark.text(response.status.remark);
                    total_pices.text(response.details.totalNumberOfPieces);
                    // console.log(obj.shipments[0].destination.address.addressLocality);


                 //   console.log(response.events);
                    $('#acc_table').empty();
                    var tableData=response.events
                    $(tableData).each(function (i, rowData) {
                        var row = $('<tr></tr>');

                        var inc=i+1;
                        $(rowData).each(function (j, cellData) {
                            var arr=cellData.pieceIds;
                            if(arr != null){
                                var arr_len=arr.length;
                            }else {
                                 arr_len=0
                            }
                            console.log(arr_len)
                            row.append($('<td>'+inc+'</td>'));
                            row.append($('<td>'+cellData.location.address.addressLocality+'</td>'));
                            row.append($('<td>'+cellData.description+'</td>'));
                            row.append($('<td>'+cellData.timestamp+'</td>'));
                            row.append($('<td>'+arr_len+'</td>'));
                        });
                        $('#acc_table').append(row);
                    });

                },
                error: function(result) {
                    // $('.modal-body').empty();
                    var origin=$('#origin');
                    origin.empty();
                    var destination=$('#destination');
                    destination.empty();
                    var status_address=$('#status_address');
                    status_address.empty();
                    var status=$('#status');
                    status.empty();
                    var status_desp= $('#status_desp');
                    status_desp.empty();
                    var status_remark=$('#status_remark');
                    status_remark.empty();
                    var total_pices=$('#total_pices');
                    total_pices.empty();
                    $('#acc_table').empty();
                    alert("Error Page Not Found.Make Sure you entered the correct tracking number.")
                  //  $('.modal-footer').html('<h3 style="text-align: center">Error Page Not Found.Make Sure you entered the correct tracking number.</h3>');
                }
            })

        });

        function arrayToTable(tableData) {
            var table = $('<table></table>');

            return table;
        }
        $(document).ready(function(){
            //My work
            $('#create_job').click(function (){
                // $('#customer_id').find('option:eq(0)').prop('selected', true)
                // $('#customer_id').val($('#customer_id option:first').val())


                $('#createModal').modal('show');
                // $('#customer_id option').each(function (){
                //     if($(this).val()==''){
                //         $('#customer_id').val('')
                //     }
                // });
                // $('#combination_id').val('');
            })

            // $(document).on('click','#customer_id',function (){
            // var thiss = $(this)
            //
            // $(this).find('option').each(function (){
            //     if ($(this).val() == ''){
            //         thiss.val('')
            //         thiss.text('')
            //     }
            // })

            // alert($(this).find('option:selected').text())
            // })

            //Combinations of Customer
            $('#customer_id').on('change',function (){

                $('#acc_table').find('tr:gt(0)').remove()

                var customer_id = $(this).val();
                // alert(customer_id)


            });



            $('a[data-toggle="tab"]').on('show.bs.tab', function(e) {
                localStorage.setItem('activeTab', $(e.target).attr('href'));
            });
            var activeTab = localStorage.getItem('activeTab');
            if(activeTab){
                $('#myTab a[href="' + activeTab + '"]').tab('show');
            }
        });
        function openCity(evt, cityName) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tabcontent");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tablinks");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(cityName).style.display = "block";
            evt.currentTarget.className += " active";
        }

        // Get the element with id="defaultOpen" and click on it

        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
    </script>

    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                "order": false,
                "pageLength": 100
//                "order": [[ 3, "desc" ]]
            } );
        } );$(document).ready(function() {
            $('#example1').DataTable( {
                "order": false,
                "pageLength": 100
//                "order": [[ 3, "desc" ]]
            } );
        } );
    </script>


@stop
