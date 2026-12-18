@extends('voyager::master')

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')

        <style>
          .tablenre{
          width: 100%;
              border-collapse: collapse;
              margin-top: 20px;
              border: 1px solid #ddd;
              border-radius: 5px;
              background-color: transparent;

          }
         td,th{
             border: 1px solid black;
             text-align: center;
          }
         .maintile{
        color: #0a58ca;
             font-weight: 800;
         }
          .mainqty{
        color: red;
             font-weight: 800;
         }
          .mainheading{
              color: black;
              font-weight: 800;
          }
          .mainname{
              color: black;
              font-weight: 800;
          }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                         User Report
                    </p>
{{--@dd($users);--}}
                    <!DOCTYPE html>
                    <html>
                    <head>
{{--                        @dd($users);--}}


{{--                        <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCnOWw_TFNGDCKjCZMhJMXfgz93XZGgyGc"></script>--}}
{{--                        <script src="https://maps.googleapis.com/maps/api/js?key="></script>--}}

                    </head>
                    <body>
                    <div class="container-fluid">

                        <div class="page-content browse container-fluid">
                            {{--@include('voyager::alerts')--}}
                            <form action="{{url('admin/user-reports')}}" method="post">
                                @csrf
                            <div class="row">
                    <div class="col-md-3">
                        <label>From Date</label>
                        <input type="date" class="form-control from_date" name="from_date"  value="{{@$from_date}}">
                    </div>
                    <div class="col-md-3">
                        <label>End Date</label>
                        <input type="date" class="form-control end_date" name="end_date" value="{{@$to_date}}">
                    </div>
                    <div class="col-md-3">
                        <label>User</label>
                        <select  class="form-control select2" name="filter" >
                            <option @if(@$filter=="all") selected @endif value="all">All User</option>
                          @foreach($users as $user)
                                <option @if(@$filter==$user->id) selected @endif value="{{$user->id}}">{{$user->name}}</option>

                            @endforeach
                        </select>
                    </div>




                    <div class="col-md-1">

                        <button type="submit" class="btn btn-info filter" style="margin-top: 30px">Filter</button>
                    </div>
                            </div>
                            </form>

                        </div>
                    </div>
{{--                    @dd($filter)--}}
<div class="row">
    @if(@$filter=="all")
                @foreach($users as $user)
        <div class="col-md-3 col-lg-3 col-sm-6 ">
        <table class="tablenre" >
                        <thead>
                        <tr>
                            <th colspan="5" class="mainname">Name : {{$user->name}}</th>
                        </tr>
                        <tr>
                            <th class="mainheading">Module Name</th>
                            <th class="mainheading">Total Request</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td class="maintile">Query</td>
                            <td class="mainqty">{{$user->total_query}}</td>
                        </tr>
                        <tr>
                            <td class="maintile">Share & Approve </td>
                            <td class="mainqty">{{$user->total_pdf}}</td>
                        </tr>
                        <tr>
                            <td class="maintile">Estimate Invoice</td>
                            <td class="mainqty">{{$user->total_estimate}}</td>
                        </tr>
                        <tr>
                            <td class="maintile">Invoice</td>
                            <td class="mainqty">{{$user->total_invoice}}</td>
                        </tr>

                        </tr>
                        </tbody>

                    </table>
        </div>
    @endforeach
    @else
        @if($data->total_query_cnt!=0)
        <div class="col-md-12 col-lg-12 col-sm-12 ">
            <table class="tablenre" >
                <thead>
                <tr>
                    <th colspan="5" class="mainname">Query Detail</th>
                </tr>
                <tr>
                    <th class="mainheading">Query No</th>
                    <th class="mainheading">Event</th>
                    <th class="mainheading">Old Data</th>
                    <th class="mainheading">New Data</th>
                </tr>
                </thead>
                <tbody>
                @foreach($data->total_query as $dt)
                    @php
                 $order=\App\Models\UsCustomerOrderLastest::find($dt->auditable_id);
                    @endphp
{{--                    @dd($dt)--}}
                <tr>
                    <td class="maintile">{{$order->order_ref}}</td>
                    <td class="maintile">{{$dt->event}}</td>
                    <td class="maintile">{{$dt->old_values}}</td>
                    <td class="maintile">{{$dt->new_values}}</td>
                </tr>
                @endforeach


                </tbody>

            </table>
        </div>
        @endif
            @if($data->total_pdf_cnt!=0)

            <div class="col-md-12 col-lg-12 col-sm-12 ">
            <table class="tablenre" >
                <thead>
{{--                @dd($data)--}}
                <tr>
                    <th colspan="5" class="mainname">Share & Approve</th>
                </tr>
                <tr>
                    <th class="mainheading">Pdf Id</th>
                    <th class="mainheading">Event</th>
                    <th class="mainheading">Old Data</th>
                    <th class="mainheading">New Data</th>
                </tr>
                </thead>
                <tbody>
                @foreach($data->total_pdf as $dt)
                    @php
                 $order=\App\Pdf::find($dt->auditable_id);
                    @endphp
{{--                    @dd($dt)--}}
                <tr>
                    <td class="maintile">{{$order->id}}</td>
                    <td class="maintile">{{$dt->event}}</td>
                    <td class="maintile">{{$dt->old_values}}</td>
                    <td class="maintile">{{$dt->new_values}}</td>
                </tr>
                @endforeach


                </tbody>

            </table>
        </div>
            @endif

            @if($data->total_estimate_cnt!=0)

            <div class="col-md-12 col-lg-12 col-sm-12 ">
            <table class="tablenre" >
                <thead>
{{--                @dd($data)--}}
                <tr>
                    <th colspan="5" class="mainname">Estimate Details</th>
                </tr>
                <tr>
                    <th class="mainheading">Invoice Ref</th>
                    <th class="mainheading">Event</th>
                    <th class="mainheading">Old Data</th>
                    <th class="mainheading">New Data</th>
                </tr>
                </thead>
                <tbody>
{{--                @dd($data->total_estimate)--}}
                @foreach($data->total_estimate as $dt)
                    @php
                 $order=\App\Models\UsEstimateInvoice::find($dt->auditable_id);
                    @endphp
{{--                    @dd($dt)--}}
                <tr>
                    <td class="maintile">{{@$order->inv_ref}}</td>
                    <td class="maintile">{{$dt->event}}</td>
                    <td class="maintile">{{$dt->old_values}}</td>
                    <td class="maintile">{{$dt->new_values}}</td>
                </tr>
                @endforeach


                </tbody>

            </table>
        </div>
            @endif
            @if($data->total_invoice_cnt!=0)

            <div class="col-md-12 col-lg-12 col-sm-12 ">
            <table class="tablenre" >
                <thead>
{{--                @dd($data)--}}
                <tr>
                    <th colspan="5" class="mainname">Invoice</th>
                </tr>
                <tr>
                    <th class="mainheading">Invoice Ref</th>
                    <th class="mainheading">Event</th>
                    <th class="mainheading">Old Data</th>
                    <th class="mainheading">New Data</th>
                </tr>
                </thead>
                <tbody>
{{--                @dd($data->total_estimate)--}}
                @foreach($data->total_invoice as $dt)
                    @php
                 $order=\App\Models\Invoice::find($dt->auditable_id);
                    @endphp
{{--                    @dd($dt)--}}
                <tr>
                    <td class="maintile">{{@$order->inv_ref}}</td>
                    <td class="maintile">{{$dt->event}}</td>
                    <td class="maintile">{{$dt->old_values}}</td>
                    <td class="maintile">{{$dt->new_values}}</td>
                </tr>
                @endforeach


                </tbody>

            </table>
        </div>
            @endif
=
                    @endif

</div>

                    </body>
                    </html>

{{--                    <a href="{{url('admin/us-customers/create')}}" class="btn btn-success btn-add-new">--}}
{{--                        <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>--}}
{{--                    </a>--}}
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


    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif
                <script>

                    $(document).ready(function() {

                        $(document).on('click','.view_item',function (){
                            var id = $(this).attr('customer-id');

                            $.ajax({
                                url: public_var+'/admin/customer-products/'+id,
                                type: 'get',
                                success: function (response){
                                    $('#acc_table tr').remove();
                                    var product_count = response.length
                                    if (product_count>0){
                                        for (var j=0; j<product_count; j++){
                                            $('#acc_table').append('<tr><td>' +
                                                response[j].id +
                                                '</td><td>' +
                                                response[j].item_name +
                                                '</td>' +
                                                '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value='+response[j].id +' > <input type="radio" value='+response[j].id +' style="float:right;" name="parent_item"></div>  </td>' +
                                                '</tr>')
                                        }
                                    }else {
                                        $('#acc_table').append('<tr>' +
                                            '<td>' +
                                            '<h1>No Product Found</h1>' +
                                            '</td>' +

                                            '</tr>')
                                    }

                                }
                            })

                            $('#customerItem').modal('show');
                        })

                        $('.deleteCustom').click(function () {
                            var id = $(this).attr('dataid');
                            $('#deleteid').val(id);
                            $('#myModal').modal('show');
                        });})
                </script>
                <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

                <script>
                    $(document).ready(function() {
                        $('#example').DataTable( {
                            "order": false,
                            "pageLength": 100
//                "order": [[ 3, "desc" ]]
                        } );
                    } );
                </script>


            @stop
