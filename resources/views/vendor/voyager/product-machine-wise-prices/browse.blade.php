@extends('voyager::master')

@php($browse = new App\ProductMachineWisePrice())
@can('browse',$browse)
    @section('page_header')
        <style>
            /*th{*/
            /*    position: fixed;*/
            /*}*/
            .voyager {
                height: 100vh !important;
            }

            input {
                width: 100% !important;
            }

            input.country-1 {
                background-color: #ddeedd !important;
            }

            input.country-2 {
                background-color: #fcdddd !important;
            }

            input.country-3 {
                background-color: #dff3f9 !important;
            }
        </style>
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Product Machine Wise Prices
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">


                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                    @foreach($countries as $keyCountry=>$country)
                                        <li class="@if($keyCountry==0) active @endif" style="margin-right: 10px;">
                                            <a data-toggle="tab" href="#country{{$keyCountry}}"
                                               style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{$country->name}}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="tab-content">
                                    @foreach($countries as $keyCountry => $country)
                                        <div id="country{{$keyCountry}}"
                                             class="tab-pane @if($keyCountry==0) active @endif fade in">
                                            <ul class="nav nav-tabs" id="myTab1"
                                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                                @foreach($country->selected_machines as $keyMachine=>$machine)

                                                    <li class="@if($keyMachine==0) active @endif"
                                                        style="margin-right: 10px;">
                                                        <a data-toggle="tab"
                                                           href="#filetype{{$keyCountry}}22{{$keyMachine}}"
                                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                            {{$machine->machine_inflow_name}}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <div class="tab-content">
                                                @foreach($country->selected_machines as $keyMachine=>$machine)
                                                        <?php
                                                        $WidthPercentage = "15%";
                                                        ?>

                                                    <div id="filetype{{$keyCountry}}22{{$keyMachine}}"
                                                         class="tab-pane @if($keyMachine==0) active @endif fade in">

                                                        <table class="table table-hover data-table">
                                                            <thead>
                                                            <tr>
                                                                <th width="40%">Name</th>
                                                                <th width="25%">Startup Delay Time</th>
                                                                <th width="25%">Speed Reduction
                                                                    Factor
                                                                </th>
                                                                <th width="10%">Action</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            @foreach($machine->selected_products as $product)
                                                                <tr
                                                                    data-machine_id="{{$machine->id}}"
                                                                    data-id="{{$product->id}}"
                                                                    data-country_id="{{$country->id}}"
                                                                >
                                                                    <td>{{$product->img_name}}</td>
                                                                    <td><input type="number" step="any"
                                                                               data-old_value="{{@$product->all_prices->startup_delay_time}}"
                                                                               value="{{@$product->all_prices->startup_delay_time}}"
                                                                               class="startup_delay_time country-{{$country->id}}">
                                                                    </td>
                                                                    <td><input type="number" step="any"
                                                                               data-old_value="{{@$product->all_prices->speed_reduction_factor}}"
                                                                               value="{{@$product->all_prices->speed_reduction_factor}}"
                                                                               class="speed_reduction_factor country-{{$country->id}}">
                                                                    </td>
                                                                    <td>
                                                                        <button class="saveBtn btn btn-success"
                                                                                style="display:none;">Save
                                                                        </button>
                                                                    </td>

                                                                </tr>
                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>

        $(document).ready(function () {
            $(".data-table").DataTable({
                pageLength: 50
            })
        })

        $(document).on('keyup', 'input', function (e) {
            const TR = $(this).closest('tr');
            const inputs = TR.find('input');
            let showSaveButton = false;
            $.each(inputs, function (index, input) {
                if (input.value !== input.getAttribute("data-old_value")) {
                    showSaveButton = true
                    return false
                }
            })
            if (showSaveButton) {
                TR.find('.saveBtn').show();
            } else {
                TR.find('.saveBtn').hide();
            }
        });


        $(document).on('click', '.saveBtn', function () {
            const TR = $(this).closest("tr")
            var startup_delay_time = TR.find('.startup_delay_time').val();
            var speed_reduction_factor = TR.find('.speed_reduction_factor').val();
            var machine_id = TR.attr('data-machine_id');
            var product_id = TR.attr('data-id');
            var country_id = TR.attr('data-country_id');
            var postData = {
                product_id: product_id,
                machine_id: machine_id,
                country_id: country_id,
                speed_reduction_factor: speed_reduction_factor,
                startup_delay_time: startup_delay_time
            }
            console.log(postData);
            $.ajax({
                url: '/admin/product-machine-wise-prices',
                type: 'POST',
                data: postData,
                success: function (response) {
                    if(response.status === "success"){
                        toastr.success(response.message);
                        TR.find('.startup_delay_time').attr("data-old_value",startup_delay_time);
                        TR.find('.speed_reduction_factor').attr("data-old_value",speed_reduction_factor);
                        TR.find('.saveBtn').hide();
                    }else{
                        toastr.error(response.message);
                    }
                },
                error: function (xhr, status, error) {
                    console.error(error);
                }
            });

        });

    </script>
@endsection


