@extends('voyager::master')

@php $access = new App\MylorBagsCombination(); @endphp
@can('browse',@$access)
    @section('page_header')
        <style>
            .tr-heading, .tr-detail-and-table{
                width: 100%;
            }

            .tr-heading th{
                width: 100%;
                /*font-weight: bold;*/
                font-size: 20px;
                text-align: center;
            }

            .tr-detail-and-table .td-detail{
                width:20% !important;
            }

            .tr-detail-and-table .td-table{
                width:80% !important;
            }
            table th{
                font-weight: bold !important;
            }
            .no-indent {
                margin: 0;
                padding: 0;
                list-style-position: inside;
            }
            .order-header {
                font-weight: 600;
                font-size: 12px;
            }

            .order-cell {
                cursor: pointer;
                position: relative;
            }

            .order-list {
                display: none;
                margin: 0;
                padding: 5px 0;
                list-style: none;
                position: absolute;
                top: 100%;
                left: 50%;
                transform: translateX(-50%);
                background: #fff;
                border: 1px solid #ddd;
                border-radius: 4px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
                z-index: 9999;
                min-width: 100px;
                text-align: left;
            }

            .order-list li {
                padding: 5px 10px;
                font-size: 12px;
                border-bottom: 1px solid #eee;
            }

            .order-list li:last-child {
                border-bottom: none;
            }

        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-7" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                       Mylor Combination
                    </p>

                </div>
                <div class="col-md-5" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table id="example" class="table  table-bordered" style="width: 100%">
                                    <tbody>
                                    @foreach($finalData as $keyproductname=>$combination)

                                        @php
                                        $product=\App\Models\UsCustomerOrderImg::where('img_name',$keyproductname)->first();
                                        @endphp

                                        <tr class="tr-heading">
                                            <th colspan="2"><h3 style="font-weight: bold">{{$keyproductname}}</h3></th>
                                        </tr>
                                        @foreach($combination as $combination_name=>$data)
                                            <tr class="tr-detail-and-table">
                                                <td class="td-detail" style="padding: 16px; background: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
                                                    <div style="text-align: center;">
                                                        <img style="width: 100px; height: 90px; object-fit: contain; margin-bottom: 12px;"
                                                             src="https://erp.print247.us/storage/{{$product->name}}"
                                                             alt="Stand Up Pouch">
                                                        <h6 style="font-weight: 600; margin: 0 0 4px 0; padding: 0; font-size: 14px; color: #333;">
                                                            {{$keyproductname}}
                                                        </h6>

                                                        <div style="font-size: 11px; margin: 0; padding: 0; color: #666; line-height: 1.4; font-weight: 400;">
                                                            {{$combination_name}}
                                                        </div>
                                                    </div>
                                                </td>


                                                <td class="td-table">
                                                    <table class="table table-bordered" style="width: 100%">
                                                        <!-- Ranges TR -->
                                                        <tr>
                                                            <th  class="text-center" style=" font-weight: 600 !important; font-size: 12px;color: black ">Ranges</th>
                                                            @foreach($data as $dt)
                                                                <td class="text-center" style="font-size: 13px;margin: 0px;padding-left: 3px;padding-right: 0px;width: auto;font-weight: 600;color: black">{{$dt['name']}}</td>
                                                            @endforeach
                                                        </tr>
                                                        <!-- Orders TR -->
{{--                                                        @dd($data);--}}

                                                        <tr>
                                                            <th style="color: black" class="text-center order-header">Orders</th>
                                                            @foreach($data as $key => $dt)
                                                                <td
                                                                    class="text-center order-cell"
                                                                    data-target="orders-{{$combination_name}}-{{ $key }}"
                                                                    onmouseover="document.getElementById('orders-{{$combination_name}}-{{ $key }}').style.display='block'"
                                                                    onmouseout="document.getElementById('orders-{{$combination_name}}-{{ $key }}').style.display='none'"
                                                                >
                                                                    {{ $dt['total_order'] }}

                                                                    @if(!empty($dt['order_no']) && is_array($dt['order_no']))
                                                                        <ul id="orders-{{$combination_name}}-{{ $key }}" class="order-list">
                                                                            @foreach($dt['order_no'] as $keynew=>$order_ref)
                                                                                @php
                                                                                    $order_code = Str::before($order_ref, '-');
                                                                                @endphp
                                                                                <li class="text-center"><a style="text-decoration: none" target="_blank" href="https://erp.print247.us/admin/portal-complete-orders/pdf/{{$dt['order_id'][$keynew]}}" >{{ $order_code }}  || {{@$dt['weight'][$keynew]}} Kg </a></li>
                                                                            @endforeach
                                                                        </ul>
                                                                    @endif
                                                                </td>
                                                            @endforeach
                                                        </tr>

                                                        <!-- Rate TR -->
{{--                                                        @dd($data);--}}
                                                        <tr>
                                                            <th class="text-center" style=" font-weight: 600 !important; font-size: 12px;color: black ">Rate</th>
                                                            @foreach($data as $dt)
                                                                <td class="text-center">{{round($dt['rate'],2)}} $
                                                                </td>
                                                            @endforeach
                                                        </tr>
{{--                                                        <tr>--}}
{{--                                                            <th>Order Ref</th>--}}
{{--                                                            @foreach() @endforeach--}}
{{--                                                        </tr>--}}
                                                    </table>
                                                </td>
                                            </tr>

                                        @endforeach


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

@section('javascript')
    <script>
        document.querySelectorAll('.order-cell').forEach(cell => {
            cell.addEventListener('click', function(e) {
                const targetId = this.getAttribute('data-target');
                document.querySelectorAll('.order-list').forEach(ul => {
                    if (ul.id === targetId) {
                        // toggle the clicked one
                        ul.style.display = ul.style.display === 'block' ? 'none' : 'block';
                    } else {
                        // hide all others
                        ul.style.display = 'none';
                    }
                });
            });
        });

        // (Optional) Click outside to close any open list
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.order-cell')) {
                document.querySelectorAll('.order-list').forEach(ul => ul.style.display = 'none');
            }
        });
    </script>
@stop
