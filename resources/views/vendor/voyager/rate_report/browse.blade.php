@extends('voyager::master')

@php  $customerset=App\Models\UsCustomerOrderImg::first();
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
                   Rate Report
                </p>

                <a href="{{url('admin/base-price-parents/create')}}" class="btn btn-success btn-add-new">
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
                                        Range
                                    </th>
                                    <th>
                                       Type
                                    </th>
                                    <th>
                                       Rate
                                    </th>
                                    <th>
                                    Avg    Rate
                                    </th>



                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($data)>0)
                                    @foreach($data as $dt)
                                        {{--{{dd($user)}}--}}
@php
$data=$dt->basePrice->where('base_price_name','shipment_cost')->first();
$avg=0;
$arr=[];

        if($dt->type == 1) {
            $dt->rate_logs=\App\RateLog::where('type',2)->whereBetween('wps', [$dt->start, $dt->end])->get();
        }elseif($dt->type == 2){
            $dt->rate_logs=\App\RateLog::where('type',1)->whereBetween('wps', [$dt->start, $dt->end])->get();
    }else{
            $dt->rate_logs=\App\RateLog::where('type',$dt->type)->whereBetween('wps', [$dt->start, $dt->end])->get();
        }

//dd($dt->rate_logs);
if(count($dt->rate_logs)>0){
foreach ($dt->rate_logs as $key=>$rate_log){

if(@$rate_log->wps>0){
//    if($rate_log->rate>0){
    $price=$rate_log->rate*$rate_log->quantity;

       $arr[$rate_log->wps]=round(($price/$rate_log->wps), 0).' /KG';

//    }



//dd($price,$rate_log->wps);

$avg=$avg+($price/$rate_log->wps);
//}
}
}
}
if(count($dt->rate_logs->where('rate','>',0))>0){
$avg=$avg/count($dt->rate_logs->where('rate','>',0));
}

$total = $data->price;
$number = $avg; // Change this to your desirezzd number

$max=($avg/5)*6;
$min=($avg/5)*4;
//dd($max,$min,$total,$number);

if ($total <= $max && $total >= $min) {
    // 20% less or 20% greater, set color to transparent
    $color = 'background-color:transparent';
} elseif ($total < $min) {
    // Greater than 20%, set color to green
    $color = 'background-color:green;color:white';
} elseif ($total > $max) {
    // Greater than 20%, set color to green
    $color = 'background-color:red;color:white';
}else{
    $color = 'background-color:blue';
}


@endphp
                                        <tr id="myTable" style="{{$color}}">

                                        <td>
                                                {{$dt->start}}KG to {{$dt->end}}KG
                                            </td>
                                            <td>
                                                {{@$dt->fileType->name}}
                                            </td>
                                            <td>
                                                {{@$data->price}}
                                            </td> <td>
                                                {{@$avg}}
{{--                                                <br>--}}
{{--                                                {{print_r($arr)}}--}}
                                            </td>




                                            <td class="no-sort no-click text-right" id="bread-actions">

                                                <div class="btn-toolbar">
                                                        {{--                                                        <button dataid="{{$us_customer->id}}" class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
                                                        {{--                                                            <i class="voyager-trash"></i> <span>Delete</span>--}}
                                                        {{--                                                        </button>--}}



                                                    <button type="button" data-range="{{$dt->start}}KG to {{$dt->end}}KG"  data-name="{{@$dt->fileType->name}}" data-id="{{json_encode($arr)}}" class="btn  btn-warning showbutton pull-right"> <i class="voyager-eye"></i> <span>View Report</span></button>


                                                </div>


                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="myModal" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rate Log Report</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div id="modal_body" class="modal-body">
                    Name: <span id="name"></span><br>
                    Range: <span id="range"></span><br>
         <table class="table table-bordered" id="acc_table">
             <thead>
             <th>Total Weight</th>
             <th>Price per kg</th>
             </thead>
             <tbody class="appendtable">
             <tr>
                 <td>1</td>
                 <td>2</td>
             </tr>
                </tbody>
         </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
{{--                    <button type="button" class="btn btn-primary">Save</button>--}}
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

        $(document).ready(function() {
            $(".showbutton").click(function(){
                var data = $(this).attr('data-id');
                var name = $(this).attr('data-name');
                var range = $(this).attr('data-range');
                data = JSON.parse(data);
                $('.appendtable').empty();
                var tableBody = $('.appendtable');

                // Loop throucongh the data and append rows to the table
                console.log(data);
                $.each(data, function(key, value) {
                    console.log("Key: " + key + ", Value: " + value);

                    var newRow = $('<tr>');
                    newRow.append($('<td>').text(key));
                    newRow.append($('<td>').text(value));
                    tableBody.append(newRow);
                });
                console.log(data);
                $("#myModal").modal('show');
            });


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
                // "order": false
                "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
