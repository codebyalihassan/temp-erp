@extends('voyager::master')

@php  $biocosoutward=App\Models\CustomerLedger::first(); @endphp
@can('browse',$biocosoutward)

@section('page_header')
    <style>
        .body{
            color: black !important;
        }
        p { color: #000000 !important; }
        .select2-container--default .select2-selection--single {
            border: 1px solid;
            border-right: 1px solid;
            border-radius: 3px;
            height: 34px;
            padding: 3px;
        }.bold{
             font-weight: bold;
         }
        .row>[class*=col-] {
            margin-bottom: 0px;
        }.emp_block{
             background: #eee;
             padding: 12px 5px 5px 5px;
         }
        .row {
            margin-right: 0px;
            margin-left: 0px;
        }.adj{
             color: #5b8686;
             text-decoration: none!important;
         }

        @media print {


.app-footer{
    display: none !important;
}
            .noprint{
                display: none !important;

            }
            .small{
                font-size: 8px !important;
            }
            .emp_block{
                margin-top: -40px !important;
            }

            .right{
                position:relative; left:70%;


            }
            .pmt{
                margin-top: -15px;
            }
            .wd{
                width: 90px !important;
            }
            .cent{
                text-align: center !important;
            }
            .cus_id{
                position: absolute;
                margin-top: -50px !important;

            }
            .cus_id_d{
                position: absolute;
                margin-top: -32px !important;

            }
            .fw{
                font-weight: 100 !important;
            }
            .tp{
                position: absolute;
                margin-top: -50px !important;
            }
            .tpd{
                position: absolute;
                margin-top: -32px !important;
            }
            @page {
                margin: 0 !important;
                font-size: 10px !important;
            }



        }

    </style>
    <form action="{{url('admin/customer-ledgers')}}" method="post">
        {{csrf_field()}}

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-3 cent" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="fas fa-hand-holding-usd"></i>
                        Customer Ledger
                    </p>
                </div>
                <div class="col-md-3 noprint" style="margin-bottom: 0px;margin-top: 13px">

                    <label class="bold noprint">Select Customer:</label>
                    <select id="cus1" class="form-control noprint select2" required name="customer_id">
                        <option value="">Select One</option>
                        <option @if(@$employee_id == 0)selected @endif value="0">All</option>
                        @foreach($customers as $customer)
                            <option @if(@$customer_id == $customer->id)selected  @endif value="{{$customer->id}}">{{strtoupper($customer->company_name)}}</option>
                        @endforeach
                    </select>


                </div>
                <div class="col-md-3 noprint" style="margin-bottom: 0px;margin-top: 13px">

                    <label class="bold">From:</label>
                    @if(empty($from))
                        <input id="" type="date"  required value="{{date('Y-m-d',strtotime('2019-07-01'))}}" name="from_date" class="form-control">
                    @else
                        <input type="date"  required value="{{@$from}}" name="from_date" class="form-control">
                    @endif


                </div>
                <div class="col-md-3 noprint" style="margin-bottom: 0px;margin-top: 13px">
                    <label class="bold">To:</label>
                    @if(empty($to))
                        <input id="today" type="date" class="form-control" value="{{@$to}}" name="to_date">
                    @else
                        <input type="date" class="form-control" value="{{@$to}}" name="to_date">
                    @endif


                </div>

            </div>
            <button type="submit" class="btn btn-success noprint" style=" display: block;margin: 0 auto;margin-bottom: 10px">GO</button>
            <button type="button" class="noprint btn btn-info -pull-left " style=" display: block;margin-left: 9.5%" id="print"> <span class="voyager_print">Print</span></button>
        </div>
    </form>
@stop

@section('content')
    <div class="page-content browse container-fluid">

        <div class="row" >

            <div class="col-md-10 col-md-offset-1">

                <div class="panel panel-bordered">
                    {{--                    @if(@$temp)--}}
                    {{--                        <p style="font-weight: bold;font-size: xx-large;text-align: center;color: #555;line-height: 0;margin-top: 40px;">Total Balance Till {{date('d-M-Y',strtotime(@$to))}}: $   {{number_format(@$temp,2)}}</p>--}}
                    {{--                    @endif--}}
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        @if(count($g_customer_ledger) > 0)
                            @foreach(@$g_customer_ledger as $key11=> $customer_ledger)

                                <div class="row emp_block">

                                    <div class="col-md-2 cent">

                                        <p style="font-weight: bold">Name</p>

                                    </div>
                                    <div class="col-md-6  pmt cent">
{{--@dd($customer_ledger)--}}
                                        <p style="font-weight: 900"> {{@$customer_ledger['name']['company_name']}}</p>

                                    </div>
                                    <div class="col-md-2">
                                        <p style="font-weight: bold">Balance</p>


                                    </div>
                                    <div class="col-md-2 pmt fw">

                                        <p style="font-weight: 900">{{number_format($customer_ledger['temp'],2)}}</p>

                                    </div>
                                    <div class="col-md-2 right pmt cus_id">

                                        <p style="font-weight: bold">Customer ID</p>
                                    </div>
                                    <div class="col-md-6 right pmt cus_id_d">
                                        <p style="font-weight: 900"> EP-{{sprintf('%05d',@$key11)}}</p>

                                    </div>
                                    <div class="col-md-2 pmt ">

                                        <p style="font-weight: bold">Total Invoices Amount</p>
                                    </div>
                                    <div class="col-md-2  pmt">

                                        <p style="font-weight: 900">{{number_format($customer_ledger['x'],2)}}</p>

                                    </div>
                                    <div class="col-md-2">

                                    </div>
                                    <div class="col-md-6">


                                    </div>
                                    <div class="col-md-2 right pmt tp">

                                        <p style="font-weight: bold">Total Payment Amount</p>
                                    </div>
                                    <div class="col-md-2 right pmt tpd">

                                        <p style="font-weight: 900">{{number_format($customer_ledger['y'],2)}}</p>

                                    </div>
{{--                                    <div class="col-md-2">--}}

{{--                                        <p style="font-weight: bold">Balance</p>--}}
{{--                                    </div>--}}
{{--                                    <div class="col-md-2">--}}

{{--                                        <p>$  {{number_format($customer_ledger->balance,2)}}</p>--}}

{{--                                    </div>--}}
                                </div>
                                <div >

                                    <table class="table small">
                                        <thead>
                                        <tr>
                                            <th>
                                                Date
                                            </th>

                                            <th>
                                                Voucher
                                            </th>
                                            <th>
                                                Refrense Number
                                            </th>
                                            <th >
                                                Narrations
                                            </th>
                                            <th >
                                               Invoices
                                            </th>
                                            <th>
                                                Payments
                                            </th>


                                            <th class="text-right">
                                                Balance
                                            </th>
                                        </tr>
                                        </thead>
                                        <tbody>
{{--                                        @dd(@$customer_ledger[$key11])--}}

@if(@$customer_ledger[$key11])
                                        @foreach(($customer_ledger[$key11]) as  $key=>$details)

                                            <tr id="myTable">

                                                <td>
                                                    <span class="font-weight-bold">{{date('d-M-Y',strtotime(@$details['created_at']))}}</span>
                                                </td>

                                                <td>

                                                    <b style="font-weight: bold">
                                                        @if(@$details['id'])
                                                        <a href="{{asset('admin/us-customer-invoice/'.@$details['id'])}} " target=”blank”>   {{@$details['voucher']}}</a>
                                                        @else
                                                            {{@$details['voucher']}}

                                                        @endif
                                                    </b>

                                                </td>
                                                <td>

                                                    <b style="font-weight: bold">
                                                  {{@$details['reference_number']}}
                                                    </b>

                                                </td>
                                                <td>

                                                    <b style="font-weight: bold">
{{--                                                        @if(@$details['pay'] || @$details['deduction'])--}}
{{--                                                            <a href="#" data-toggle="tooltip" class="adj" data-placement="top" title=" {{$details['narration1']}}"> {{$details['narration']}}   </a>--}}
{{--                                                        @else--}}
                                                            {{@$details['narration']}}
{{--                                                        @endif--}}
                                                    </b>

                                                </td>
                                                <td>

                                                    <span class="font-weight-bold">
                                                        @if(@$details['type'] == 'invoice')
                                                            $  {{ number_format(@$details['inv_amount'],2)}}
                                                        @elseif(@$details['type'] =='refund')
                                                            $  {{ number_format(@$details['payment'],2)}}

                                                        @endif
                                                    </span>
                                                </td>

                                                <td>
                                                         <span class="font-weight-bold">
                                                        @if(@$details['type'] == 'customer_payment')
                                                                 $  {{ number_format(@$details['payment'],2)}}
                                                             @elseif(@$details['type'] == 'sale_return')
                                                                 $  {{ number_format(@$details['return_amount'],2)}}

                                                             @endif
                                                    </span>

                                                </td>
                                                <td class="text-right">

                                                    <span class="font-weight-bold">  $  {{ number_format(@$details['balance'],2)}}</span>

                                                </td>









                                            </tr>

                                        @endforeach
@endif
                                        @if( @$customer_ledger['brought_forward'])
{{--                                            @dd($customer_ledger['brought_forward']);--}}

                                            <tr id="myTable">

                                                <td>
                                                    <span class="font-weight-bold"> </span>
                                                </td>
                                                <td>
                                                    <span class="font-weight-bold"> </span>
                                                </td>

                                                <td>

                                                    <b style="font-weight: bold">
                                                        Brought Forward
                                                    </b>

                                                </td>
                                                <td>
                                                    <span class="font-weight-bold"> </span>


                                                </td>

                                                <td>


                                                </td>
                                                <td class="text-right">

                                                    <span class="font-weight-bold">  $  {{number_format( $customer_ledger['brought_forward'],2)}}</span>

                                                </td>









                                            </tr>
                                        @endif



                                        </tbody>
                                    </table>
                                    <hr style="background: #eee;border-top: 1px solid #eee;">
                                </div>





                            @endforeach

                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>

@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        $(document).ready(function(){
            $('[data-toggle="popover"]').popover();
            trigger: 'focus'
        });
        $(document).ready(function(){
            $('[data-toggle="tooltip"]').tooltip();
        });
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');

                console.log(id);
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

            } );
        } );

        document.querySelector("#today").valueAsDate = new Date();
        var date = new Date();
        document.querySelector("#firstdate").valueAsDate = new Date(date.getFullYear(), date.getMonth(), 2);

        //   date.setDate(date.getDate() - 30);
        //    document.querySelector("#firstdate").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() - 30);
    </script>
    <script>
        $( function() {
            $( "#datepicker" ).datepicker();
        } );
        $('#print').click(function (){
            window.print();
        })
    </script>

@stop
