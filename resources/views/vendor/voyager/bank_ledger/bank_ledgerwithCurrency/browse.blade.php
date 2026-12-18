@extends('voyager::master')

@php  $lfLadger=App\Models\PaymentTransaction::first(); @endphp
@can('browse',$lfLadger)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-5" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-news"></i>
                   Bank Ledger
                </p>

                {{--<a href="{{url('admin/liberty-factory-pcs/create')}}" class="btn btn-success btn-add-new">--}}
                {{--<i class="voyager-plus"></i> <span>Add Payments</span>--}}
                {{--</a>--}}
            </div>

            <div class="col-md-4" style="margin-bottom: 0px">
                <p class="page-title" style="color: black;padding-left: 10px">
                    <i class=""></i>
                    Expense in {{Date('M')}} = {{$symbol}}  {{number_format(@$monthly_expense,2)}}
                </p>


            </div>

            <div class="col-md-3" style="margin-bottom: 0px">
                <p class="page-title" style="color: black;padding-left: 10px">
                    <i class=""></i>
                    Balance = {{$symbol}}  {{number_format(@$temp,2)}}
                </p>


            </div>




            <div class="col-md-4" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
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
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>



                        <div class="row">
                            <div class="col-md-2">
                                <h2 >Bank Ledger</h2>
                            </div>
                            <div class="col-md-1">
                                <label id="filter" style="float: right; font-size: 20px; margin-top: 18px;" for="">Filter <span id="fiter_icon"><i class="fas fa-chevron-left"></i></span></label>
                            </div>
                            <form  action="{{url('/admin/bank-ledgers')}}" method="post">
                                @csrf
                                <div class="col-md-5">
                                    <div id="form">
                                        <div class="col-md-4">
                                            <h4>Bank:
                                                <select class="form-select form-control select2" required aria-label="Default select example" name="account_id">
                                                    <option value="">Select one</option>
                                                    @foreach($accounts as $account)
                                                        <option @if($account_id == $account->id) selected @endif value="{{$account->id}}">{{$account->bank_name}}</option>
                                                    @endforeach

                                                </select>
                                            </h4>
                                        </div>
                                        <div class="col-md-3" >
                                            <h4>From: <span><input type="date" id="from_date"  placeholder="yyyy-mm-dd"  class="from_date form-control" value="{{date('Y-m-d',strtotime($from))}}" required name="from_date"></span> </h4>
                                        </div>
                                        <div class="col-md-3">
                                            <h4>To: <input type="date" id="to_date" class="to_date form-control" value="{{date('Y-m-d',strtotime($to))}}" required name="to_date"></h4>
                                        </div>


                                        <div class="col-md-2">
                                            <button type="submit" id="generate" style="margin-top: 20px;"  class="btn btn-primary">Generate</button>
                                        </div>
                                    </div>

                                </div>
                                {{--                                <div class="col-md-2">--}}
                                {{--                                    <h4>To: <input type="date" id="to_date" class="to_date form-control" value="{{$to_date}}" required name="to_date"></h4>--}}
                                {{--                                </div>--}}

                            </form>
                            <input type="hidden" value="{{\Carbon\Carbon::now()->format('Y-m-d')}}" id="date_now">
                            <div class="col-md-4" style="margin-top: 22px;">

                                <div class="pull-right">
                                    <h4 style="color: red; float:left;"> Total Expenses: {{number_format($out_amount) }}</h4>
                                </div>

                                <div  class="pull-right" {{--class="pull-left"--}}>
                                    <h4 style="color: green;" > Total Amount In: {{number_format($in_amount)}}  <span style="color: black"> &nbsp | &nbsp </span> </h4>
                                </div>



{{--                                <div --}}{{--class="pull-left"--}}{{-->--}}
{{--                                    <h4 style="color: green; float:right;" >Total Amount In: {{@number_format($in_amount)}}</h4>--}}
{{--                                </div>--}}
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>
                                    <th>
                                        Date
                                    </th>
                                    <th>
                                        Voucher Number
                                    </th>
                                    <th style="width: 350px">
                                        Narrations
                                    </th>
                                    <th>
                                        Amount Received
                                    </th>
                                    <th>
                                        Expenses
                                    </th>

                                    <th>
                                        Balance
                                    </th>

                                    {{--<th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
                                </tr>
                                </thead>
                                <tbody>

                                @if(count( $result )>0)
                                    @foreach($result as $key => $results)
{{--                                    @if($results['ref_type'] != 'sale_return')--}}
                                        <tr id="myTable">

                                            <td>
{{--                                                <span class="font-weight-bold"> {{date('d-M-Y',strtotime(@$results['date']))  }}</span>--}}
                                                <span class="font-weight-bold"> {{date('d-M-Y',strtotime($results['date']))}}</span>

                                            </td>

                                            <td>

                                                <b style="font-weight: bold">{{ @$results['voucher'] }}</b>

                                            </td>
                                            <td>
                                                <span class="font-weight-bold">  @if(!empty($results['narration1'])) {{$results['narration1'].' ||'}} @endif {{ @$results['narration'] }}</span>


                                            </td>
                                            <td style="text-align: right">
                                                @if(@$results['in_amount'])
                                                    <p style="font-weight: bold">{{$symbol}}  {{number_format(@$results['in_amount'],2)}}
                                                        <span style="color: green;font-size: 16px" class="voyager-double-up"> </span>
                                                    </p>
                                                @endif


                                            </td>

                                            <td style="text-align: right">
                                                @if(@$results['out_amount'])
                                                    <p style="font-weight: bold">{{$symbol}}  {{number_format(@$results['out_amount'],2)}}
                                                        <span style="color: red;font-size: 16px" class="voyager-double-down"> </span>
                                                    </p>
                                                @endif

                                            </td>


                                            <td style="text-align: right">
                                                <p style="font-weight: bold">{{$symbol}}  {{number_format(@$results['balance'],2)}}</p>
                                            </td>


                                        </tr>
{{--                                    @endif--}}

                                    @endforeach

                                    @if( @$brought_forward)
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

                                                <span  style="font-weight: bold">  {{$symbol}}  {{number_format( $brought_forward,2)}}</span>

                                            </td>

                                        </tr>
                                    @endif
                                @endif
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

@section('javascript')
    <script>

        $(document).ready(function() {

            $('#pending_exp').text('('+$('#total_pending_expense').val()+')')

            $('.toggle_main').find('.toggle_content').hide()
            $('#filter').click(function (){
                // $('#form').hide('slow')
                if($('#form').css('display') == 'none'){
                    $('#form').show('slow')
                    $('#fiter_icon').empty()
                    $('#fiter_icon').append('<i class="fas fa-chevron-left"></i>')
                    // desc.empty()
                    // desc.append('<i class="fas fa-chevron-up"></i>')
                    // $(this).closest('.toggle_main').css('border-radius','0px');
                }else {
                    $('#form').hide('slow')
                    $('#fiter_icon').empty()
                    $('#fiter_icon').append('<i class="fas fa-chevron-right"></i>')
                    // desc.empty()
                    // desc.append('<i class="fas fa-chevron-down"></i>')
                }
            })
            $('.toggle_heading').click(function (){
                var thiss = $(this).closest('.toggle_main').find('.toggle_content')
                var desc = $(this).closest('.toggle_main').find('.desc')
                if(thiss.css('display') == 'none'){
                    thiss.show('slow')
                    desc.empty()
                    desc.append('<i class="fas fa-chevron-up"></i>')
                    $(this).closest('.toggle_main').css('border-radius','0px');
                }else {
                    thiss.hide('slow')
                    desc.empty()
                    desc.append('<i class="fas fa-chevron-down"></i>')
                }
            })


            $('#to_date').on('change',function (){
                var todate =  $(this).val()
                var from_date = $('#from_date').val();
                var date_now = $('#date_now').val();
                if(Date.parse(todate) < Date.parse(from_date) || Date.parse(todate) > Date.parse(date_now)){
                    toastr.error('Invalid Date Select')
                    $('#generate').attr('type','button')
                }else {
                    $('#generate').attr('type','submit')
                }
            })
            $('#from_date').on('change',function (){
                var  from_date =  $(this).val()
                var todate = $('#to_date').val();
                var date_now = $('#date_now').val();
                if(Date.parse(todate) < Date.parse(from_date) || Date.parse(from_date) > Date.parse(date_now)){
                    toastr.error('Invalid Date Select')
                    $('#generate').attr('type','button')
                }else {
                    $('#generate').attr('type','submit')
                }
            })

            $('#generate').on('click',function (){
                var type = $(this).attr('type')
                if(type == 'button'){
                    toastr.error('Please Correct Date')
                }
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
                // "order": [[ 1, "desc" ]],
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>

@stop
