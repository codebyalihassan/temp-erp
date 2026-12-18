@extends('voyager::master')

{{--@php  $customerset=App\Customer::first(); @endphp--}}
{{--@can('browse',$customerset)--}}

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                  Area Report
                </p>

                <a href="{{url('admin/vendors/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
{{--                <a href="{{url('admin/supplier_data_insert?id=1')}}" class="btn btn-success btn-add-new">--}}
{{--                    <i class="voyager-plus"></i> <span>Opening Balance</span>--}}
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
                        {{--@if ($isServerSide)--}}
                        {{--<form method="get" class="form-search">--}}
                        {{--<div id="search-input">--}}
                        {{--<select id="search_key" name="key">--}}
                        {{--@foreach($searchable as $key)--}}
                        {{--<option value=""></option>--}}
                        {{--@endforeach--}}
                        {{--</select>--}}
                        {{--<select id="filter" name="filter">--}}
                        {{--<option value="contains" >contains</option>--}}
                        {{--<option value="equals" >=</option>--}}
                        {{--</select>--}}
                        {{--<div class="input-group col-md-12">--}}
                        {{--<input type="text" class="form-control" placeholder="" name="s" value="">--}}
                        {{--<span class="input-group-btn">--}}
                        {{--<button class="btn btn-info btn-lg" type="submit">--}}
                        {{--<i class="voyager-search"></i>--}}
                        {{--</button>--}}
                        {{--</span>--}}
                        {{--</div>--}}
                        {{--</div>--}}
                        {{--</form>--}}
                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th>
                                       ID
                                    </th><th>
                                       Date
                                    </th>
                                    <th>
                                        L * W * H
                                    </th>
                                    <th>
                                       Cus Name
                                    </th>
                                    <th>
                                       Product Name
                                    </th>


                                    <th>
                                       Area
                                    </th>
                                    <th>
                                      Layout Area
                                    </th>
                                    <th>
                                       Dieline
                                    </th>
                                    <th>
                                        Area 1
                                    </th>
                                    <th>
                                        Area 2
                                    </th>
                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($data)>0)
                                    @foreach($data as $dt)
                                        @php
                                            if($dt->type==1){
                                            $dimension=json_decode($dt->dimension);
                                            $l=$dimension[0];
                                            $w=$dimension[1];
                                            $h=@$dimension[2];
                                            $lcm=$dimension[0]*2.54;
                                            $wcm=$dimension[1]*2.54;
                                            $hcm=@$dimension[2]*2.54;

                                            $base_area=($hcm*(($lcm+$wcm)*2))+($hcm*(10*0.1));
                                            $area=$base_area+(10*2)+(12*4);
                                     $tuckflap=((floatval($l) * (floatval($w) + floatval(12) / 25.4)) * 6.4512);
                                    $side_flap=(((floatval(12 * 0.1) + floatval($wcm)) / 2) * ($wcm - 0.7));
                                    $area = (floatval($base_area) + floatval($tuckflap * 2) + floatval($side_flap * 4));
                                    $short=(floatval($base_area) + floatval($tuckflap * 1) + floatval(($wcm * 0.20 * $wcm) * 2) + (floatval(($lcm * $wcm) * 2) - (($lcm * $wcm) * 0.2)));

                                    }



                                        @endphp
                                        @if(count($dimension)==3)
                                            @if(@$_REQUEST['dev']==1)
                                                @php
                                                    $margin=@$_REQUEST['margin'] ?? 20;
                                                        $margin=$margin/100;
                                                        $minarea=$area-($area*$margin);
                                                                 $maxarea=$area+($area*$margin);
                                                @endphp
                                                @if($minarea<$dt->area && $maxarea>$dt->area)
                                                    @else
                                                    <tr id="myTable">
                                                        <td>
                                                            <span class="font-weight-bold">{{$dt->id}} </span>
                                                        </td><td>
                                                            <span class="font-weight-bold">{{date('m-d-Y',strtotime($dt->created_at))}} </span>
                                                        </td>
                                                        <td>
                                                            <span class="font-weight-bold">{{implode(" * ", json_decode($dt->dimension))}} </span>
                                                        </td>
                                                        <td>
                                                            {{@$dt->main->customer->company_name}}
                                                        </td>
                                                        <td>
                                                            {{@$dt->usOrderdelImg->img_name}}
                                                        </td>
                                                        @php
                                                        $margin=@$_REQUEST['margin'] ?? 20;
                                                        $margin=$margin/100;
                                                        $minarea=$area-($area*$margin);
                                                                 $maxarea=$area+($area*$margin);
                                                            @endphp
                                                        <td>

                                                            @if($minarea<$dt->area && $maxarea>$dt->area)
                                                                <span class="font-weight-bold" >{{$dt->area}} </span>

                                                            @else
                                                                <span class="font-weight-bold" style="color: red">{{$dt->area}} </span>
                                                            @endif
                                                        </td>

                                                        <td>
                                                            @if($dt->file)
                                                                <span class="font-weight-bold"><a href="{{$dt->file}}" target="_blank">View</a> </span>
                                                            @endif
                                                        </td>

                                                        <td>{{round($area,2)}}</td>
                                                        <td>{{round($short,2)}}</td>
                                                        <td>
                                                            <a href="https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/{{ $dt->us_customer_order_id }}/edit" class="btn btn-success">Calculate</a>
                                                            <a href="https://erp.print247.us/admin/us-customer-order-latests/dieline/{{ $dt->us_customer_order_id }}/edit" class="btn btn-success">Dieline</a>
                                                        </td>



                                                    </tr>
                                                @endif
                                                @else
                                        <tr id="myTable">
                                            <td>
                                                <span class="font-weight-bold">{{$dt->id}} </span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{date('m-d-Y',strtotime($dt->created_at))}} </span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{implode(" * ", json_decode($dt->dimension))}} </span>
                                            </td>
                                            <td>
                                               {{@$dt->main->customer->company_name}}
                                            </td>
                                            <td>
                                                {{@$dt->usOrderdelImg->img_name}}
                                            </td>
                                            <td>
                                                @php
                                                    $margin=@$_REQUEST['margin'] ?? 5;
                                                            $margin=$margin/100;
                                                            $minarea=$dt->layout_area-($dt->layout_area*$margin);
                                                                     $maxarea=$dt->layout_area+($dt->layout_area*$margin);
                                                @endphp
                                                @if($minarea<$dt->area && $maxarea>$dt->area)
                                                    <span class="font-weight-bold" >{{$dt->area}} </span>

                                                @else
                                                <span class="font-weight-bold" style="color: red">{{$dt->area}} </span>
                                                @endif
                                            </td>
                                            <td>
                                                {{@$dt->layout_area }}
                                            </td>                                            <td>
                                                @if($dt->file)
                                                <span class="font-weight-bold"><a href="{{$dt->file}}" target="_blank">View</a> </span>
                                                @endif
                                            </td>

                                           <td>{{round($area,2)}}</td>
                                            <td>{{round($short,2)}}</td>
                                            <td>
                                                <a href="https://erp.print247.us/admin/us-customer-order-latests/calculate_price/web/{{ $dt->us_customer_order_id }}/edit" class="btn btn-success">Calculate</a>
                                                <a href="https://erp.print247.us/admin/us-customer-order-latests/dieline/{{ $dt->us_customer_order_id }}/edit" class="btn btn-success">Dieline</a>
                                            </td>



                                        </tr>
                                                @endif
                                        @endif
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

    {{-- Single delete modal --}}
    {{--<div class="modal modal-danger fade" tabindex="-1" id="delete_modal" role="dialog">--}}
    {{--<div class="modal-dialog">--}}
    {{--<div class="modal-content">--}}
    {{--<div class="modal-header">--}}
    {{--<button type="button" class="close" data-dismiss="modal" aria-label="{{ __('voyager::generic.close') }}"><span aria-hidden="true">&times;</span></button>--}}
    {{--<h4 class="modal-title"><i class="voyager-trash"></i> ?</h4>--}}
    {{--</div>--}}
    {{--<div class="modal-footer">--}}
    {{--<form action="#" id="delete_form" method="POST">--}}
    {{--{{ method_field('DELETE') }}--}}
    {{--{{ csrf_field() }}--}}
    {{--<input type="submit" class="btn btn-danger pull-right delete-confirm" value="">--}}
    {{--</form>--}}
    {{--<button type="button" class="btn btn-default pull-right" data-dismiss="modal"></button>--}}
    {{--</div>--}}
    {{--</div><!-- /.modal-content -->--}}
    {{--</div><!-- /.modal-dialog -->--}}
    {{--</div><!-- /.modal -->--}}
@stop

{{--@else--}}
{{--    @include('vendor.voyager.errors.authenticate_error')--}}

{{--@endcan--}}

@section('javascript')


    <script>
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
    </script>
    <script>
        $(document).ready(function () {
            $('.approveCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#approveid').val(id);
                $('#myModalapp').modal('show');
            });
        })
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                "order": false,
                "pageLength": 10000
//                "order": [[ 3, "desc" ]]
            })
        });
    </script>
    <script>
        $(document).ready(function () {
            $("#myInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            })
        });

    </script>


@stop
