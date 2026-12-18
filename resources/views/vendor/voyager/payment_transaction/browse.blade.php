@extends('voyager::master')

@php  $customerset=App\Models\PaymentTransaction::first();
 if ($customerset == null){
          $customerset = App\Models\ExpenseHead::first();;
      }
 @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Payment Transaction
                </p>

                <a href="{{url('admin/payment-transactions/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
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
                                        Transaction #
                                    </th>
                                    <th>
                                        Date
                                    </th>
                                    <th>
                                        Refrence Number
                                    </th>

                                    <th>
                                        Customer Name
                                    </th>
                                    <th>
                                       Account Holder Name
                                    </th>
                                    <th>
                                        Amount
                                    </th>
                                    <th>
                                        Transaction Type
                                    </th>

                                    <th>
                                        Status
                                    </th>
                                    <th>
                                        Proof
                                    </th>

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($detail)>0)
                                    @foreach($detail as $transaction)
                                        {{--{{dd($user)}}--}}
                                        <tr id="myTable">




                                            <td>
                                                {{@$transaction->ref_xid}}
                                            </td>
                                            <td>
                                                {{date('m-d-Y', strtotime($transaction->date))}}
                                            </td>
                                            <td>
{{--                                                $newstring = ;--}}
@if($transaction->payment_gateway=='stripe')
                                                Stripe-{{substr($transaction->reference_number, -4)}}
                                                @else
                                                    {{$transaction->reference_number}}

                                                @endif
                                            </td>

                                            <td>
                                                {{@$transaction->customer->company_name}}
                                            </td>
                                            <td>
                                                {{@$transaction->account->account_holder}}
                                            </td>
                                            <td>
                                                {{@number_format($transaction->amount,2)}} {{@$transaction->customer->currency->symbol}}
                                            </td>
                                            <td>
                                                @if($transaction->transaction_type == 'payment_in')
                                                {{"Credit"}}
                                                @endif
                                            </td>
                                            <td>
                                                @if($transaction->invoice_no == null)
                                                    <span class="text-danger" style="font-weight: bold">{{"Open Payment"}}</span>
                                                @else
                                                    <span class="text-success" style="font-weight: bold">{{"Close Payment"}}</span>

                                                @endif
                                            </td>
                                            <td>
{{--                                                @if($transaction->proof=="no_image.jpg")--}}
{{--                                                    <img src="{{asset('images/'.@$transaction->proof)}}" style="width:100px">--}}
{{--                                                @else--}}
{{--                                                    <img src="{{$transaction->proof}}" style="width:100px">--}}
{{--                                                @endif--}}
                                                <a href="#gardenImage" data-id="{{$transaction->proof}}"   onclick="controlmodal(this)" class="openImageDialog thumbnail btn btn-info" style="width: 80%;text-decoration: none;padding: 5px 2px 5px 3px;font-size: 12px;" data-toggle="modal">
                                                    View
                                                </a>
                                            </td>
                                            {{--<td>--}}
                                            {{--{{str_limit($us_customer->address,30)}}--}}
                                            {{--</td>--}}



                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                        {{--                                                        <button dataid="{{$us_customer->id}}" class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
                                                        {{--                                                            <i class="voyager-trash"></i> <span>Delete</span>--}}
                                                        {{--                                                        </button>--}}
                                                        <div class="modal fade" id="myModal" role="dialog">
                                                            <div class="modal-dialog">

                                                                <!-- Modal content-->
                                                                <div class="modal-content">
                                                                    <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Event ?</h4>
                                                                    </div>
                                                                    <div class="modal-footer">

                                                                        <form action="{{url('admin/us-customers/destroy')}}" method="post">
                                                                            {{csrf_field()}}
                                                                            {{method_field('DELETE')}}
                                                                            <input type="hidden" name="deleteid" id="deleteid">
                                                                            <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>
                                                                            <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                                                                        </form>
                                                                    </div>
                                                                </div>

                                                            </div>
                                                        </div>
                                                    <a href='{{url("admin/payment-transactions/{$transaction->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-eye"></i> <span>View</span>
                                                    </a>
                                                    @can('edit',$customerset)
                                                    <a href='{{url("admin/payment-transactions/{$transaction->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                        <i class="voyager-edit"></i> <span>Edit</span>
                                                    </a>
                                                    @endcan

                                                    @if(auth()->user()->role->name=='admin')

                                                            <a href=""   data-toggle="modal"
                                                               data-target="#delpt{{@$transaction->id}}" class="btn btn-danger pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-trash"></i>  <span>Delete</span>
                                                            </a>


                                                    @endif
                                                    <div class="modal fade" id="delpt{{@$transaction->id}}" style="display: none;">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true"></span></button>
                                                                    <h4 class="modal-title alert alert-danger" style="text-align: center;margin-bottom: 0px">

                                                                        <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Delete this?

                                                                    </h4>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <form action="{{url('admin/payment-transactions/'.$transaction->id)}}" method="post" >
                                                                        @csrf
                                                                        @method('delete')




                                                                        <div class="modal-footer">
                                                                            <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                                            <input type="submit" id="save" name="close" value="Yes Delete it." class="btn btn-danger pull-right">
                                                                        </div>
                                                                    </form>
                                                                </div>

                                                            </div>
                                                            <!-- /.modal-content -->
                                                        </div>
                                                        <!-- /.modal-dialog -->
                                                    </div>


                                                </div>


                                            </td>
                                        </tr>
                                    @endforeach
                                    <!-- Modal -->
                                    <div class="modal fade" id="gardenImage" tabindex="-1" role="dialog" aria-labelledby="gardenImageLabel">
                                        <div class="modal-dialog modal-lg" role="document">
                                            <div class="modal-content" style="width: 70%;height: 500px;margin-left: 16%;">
                                                <div class="modal-body" style="text-align: -webkit-center;">


                                                    <div class="main">
                                                        <img src="{{asset("load/loader.gif")}}" class="loader" style="padding: 15% ">
                                                        <img id="myImage" class="img-responsive myImage lightense" src="" alt="" style="width: auto;height: 377px !important;">
                                                        <div class="content" style="font-size: 20px;" id="content">
                                                        </div>
                                                    </div>

                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-danger center-block" data-dismiss="modal">close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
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
@if(1)
@section('javascript')
    @else
@section('javascript1')
    @endif

    <script>
        function controlmodal(e){
            // $(e).closest('td').find('.loader').show();
            //     let  loader=$(e).closest('tr').find('.loader');
            //
            //      let myimg= $(e).closest('tr').find('.myImage');
            // $('.myImage')
            //     .on('load', function() { $('.loader').hide(); $('.myImage').show(); console.log('ok') })
            //     .on('error', function() { console.log("error loading image"); });
            $('.loader').show();
            $('.myImage').hide();
            // setTimeout(display, 2000);
            // function display(){
            //     $('.loader').hide();
            //     $('.myImage').show();
            // }
        }


        $('#gardenImage').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget) // Button that triggered the modal

            var src = button.data('id')

            console.log(src);
            var modal = $(this)


            modal.find('.myImage').attr("src", src);
            modal.find('.myImage').on('load', function() { $('.loader').hide(); $('.myImage').show(); console.log('ok') })


            // modal.find('.myImage').load(src,function(response,status,xhr){
            //     if(status){
            //         $('.loader').hide();
            //         $('.myImage').show();
            //     }
            // })



        });


    </script>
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
                // "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
