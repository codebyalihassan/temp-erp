@extends('voyager::master')

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Customers Balances
                </p>

              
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

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>

                                    <th>
                                        CUSTOMER NAME
                                    </th>

                                    <th>
                                       INVOICES
                                    </th>
                                    <th>
                                        PAYMENTS
                                    </th>
                                    <th>
                                       BALANCE
                                    </th>
                                  

                                    
                                </tr>
                                </thead>
                                <tbody>
                                 @foreach($g_customer_ledger as $dt)

                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                
                                                <div class="">
                                                    <h4 class="m-b-0 font-16">{{@$dt['name']['company_name']}}</h4>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="color: black !important;">{{$dt['x']}}$</td>
                                        <td style="color: black !important;">{{$dt['y']}}$</td>

                                        <td style="color: black !important;">{{$dt['temp']}}$</td>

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


@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
@section('javascript')
    @else
@section('javascript1')
    @endif
    
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 1000
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
