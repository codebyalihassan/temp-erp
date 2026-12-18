@extends('voyager::master')
@php  $jobcardss=new App\Models\UsCustomerOrderLastest();
  $mainurl="us-customer-order-latests";
/*  $enable=1;*/
  @endphp
@can('add',$jobcardss)
    @section('css')
        <style>
            .sample_image {
                position: relative;
            }

            li {
                font-size: 15px;
            }
        </style>
    @stop

    @php
        if(@$_REQUEST['id']=="banner"){
                $filetypes = \App\Models\FileType::wherenotin('id',[1,2,3,4,7,8])->get();
        }else{
            $filetypes = \App\Models\FileType::wherein('id',[1,2,3,4])->get();
            }
    @endphp

    @section('content')
        <html lang="en" dir="ltr">
        @include('vendor.voyager.us_customer_order_leatest.head')
        <body>
        <form action="{{url('admin/us-customer-order-latests')}}" method="POST" enctype="multipart/form-data"
              id="myForm">
            {{ csrf_field() }}
            <div class="col-md-10 col-md-offset-1" style="background-color: white;border-radius: 30px;margin-top: 52px">
                <legend style="padding-left: 20px;padding: 11px" class="" style="">Request For Quotation</legend>
                <div class="row" style="display:flex;align-items:center">
                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Company Name</label>
                        <select class="form-control select2 customer_id"
                                style="font-weight: bold;background-color: #F7F7F9 !important"
                                name="customer_id" required>
                            <option readonly value="">Select One</option>
                            @foreach($customers as $customer)
                                <option data-customer_ship_to="{{$customer->customer_ship_to}}"
                                        value="{{$customer->id}}"
                                        data-currency="{{$customer->currency}}">{{$customer->company_name}}
                                    <span style="font-weight: bold;margin-right: 10px">({{$customer->address}} , {{$customer->street}} , {{$customer->city}}, {{$customer->state}}, {{$customer->zipcode}})</span>
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Sales Representative</label>
                        @if( Auth::user()->hasRole('admin') )
                            <select class="form-control select2" name="sale_representative_id"
                                    required>
                                <option readonly value="">Select One</option>
                                @foreach($sale_represents as $sale_represent)
                                    <option
                                        @if(@$customer_query->representative_id == $sale_represent->id) selected
                                        @endif value="{{$sale_represent->id}}">{{$sale_represent->name}}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="sale_representative_id"
                                   value="{{Auth::user()->id}}">
                            <input type="text" class="form-control"
                                   value="{{Auth::user()->name}}">
                        @endif
                    </div>
                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Date</label>
                        <input type="date" class="form-control" value="{{date('Y-m-d')}}" name="job_date" required>
                    </div>
                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Query Project Name</label>
                        <input type="text" class="form-control" id="query_project_name" name="query_project_name"
                               required>
                    </div>
                </div>
                <table class="table table-striped fulltable" id="myTable" style="background-color: white">
                    <tbody id="acc_table">
                    <tr class="count">
                        <td>
                            <div class="col-md-12">
                                <h3 class=" "
                                    style="padding: 8px;margin-left:-16px;padding-left:44px;font-size:20px;border-radius: 26px;background-color: rgb(222, 222, 222);display: flex;justify-content: space-between">
                                    Project 1
                                    <div class="addline"
                                         style="display: flex; padding-right: 50px; gap: 10px; align-items: center;">
                                        <img src="/img/plus.png" alt="add" style="height: fit-content;">
                                        <p style="color: #0aacff;font-weight: 800;font-size: 12px;margin-top: 10px;">
                                            Add New Product</p></div>
                                </h3>
                            </div>
                            <div style="margin-top: 100px">
                                @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                            </div>


                        </td>
                    </tr>
                    </tbody>
                </table>
                <button type="submit" id="save"
                        {{--onClick="valthis()"--}} class="btn btn-primary generate save">{{ __('Generate') }}</button>
                <br>
                <br>
                <br>
            </div>


        </form>

        <div id="adddata" class="hidden">
            <tr class="count">
                <td>
                    @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                </td>
            </tr>
        </div>
        @include('vendor.voyager.us_customer_order_leatest.create.all_subcategory')
        {{--        @include('vendor.voyager.us_customer_order_leatest.finishes.include_finishes_all')--}}

        <div id="dimension" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.query.dimension')
        </div>
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.query.sku')
        </div>

        @stop
        @else
            @include('vendor.voyager.errors.authenticate_error')

        @endcan
        @section('javascript')
            @include("vendor.voyager.customJs-query")
            <script>

                $('#myForm').submit(function (event) {
                    event.preventDefault();
                    $('.error').empty();
                    let error = false;

                    $(".fulltable").find(".count").each(function (index, element) {
                        const appendsku = element.querySelector(".appendsku")
                        const trs = appendsku.querySelectorAll("tr")
                        trs.forEach((tr) => {
                            const t1 = parseInt(tr.querySelector(".sku_qty1").value)
                            const t2 = parseInt(tr.querySelector(".sku_qty2").value)
                            const t3 = parseInt(tr.querySelector(".sku_qty3").value)
                            if (t1 >= t2) {
                                toastr.error("Tier 2 should be greater than Tier 1")
                                error = true
                            }
                            if (t2 >= t3) {
                                toastr.error("Tier 3 should be greater than Tier 2")
                                error = true
                            }
                        })


                        const skuNames = $(this).find(".sku_name")
                        $.each(skuNames, function (key, value) {
                            const count = key + 1
                            const skuName = value.value;
                            let trimmedStr = skuName.trim();
                            let lastChar = trimmedStr.charAt(trimmedStr.length - 1);
                            const lastInt = parseInt(lastChar);
                            if (isNaN(lastInt) || lastInt !== count) {
                                value.value = trimmedStr + " " + count
                            }
                        })

                        var s = index;
                        $(this).find(".findid").html(s);
                        $(this).find(".all_finishing").attr('name', 'all_finishing[' + index + '][]');
                        $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                        $(this).find(".label_type").attr('name', 'label_type[' + index + '][]');
                        $(this).find(".no_of_label_per_roll").attr('name', 'no_of_label_per_roll[' + index + '][]');
                        $(this).find(".maximum_roll_dia").attr('name', 'maximum_roll_dia[' + index + '][]');
                        $(this).find(".micro").attr('name', 'micro[' + index + '][]');
                        $(this).find(".mil").attr('name', 'mil[' + index + '][]');
                        $(this).find(".dimensionall").attr('name', 'dimensionall[' + index + '][]');
                        $(this).find(".sku_name").attr('name', 'sku_name[' + index + '][]');
                        $(this).find(".sku_qty1").attr('name', 'sku_qty1[' + index + '][]');
                        $(this).find(".sku_qty2").attr('name', 'sku_qty2[' + index + '][]');
                        $(this).find(".sku_qty3").attr('name', 'sku_qty3[' + index + '][]');
                        $(this).find(".color").attr('name', 'color[' + index + '][]');
                        $(this).find(".core_dia").attr('name', 'core_dia[' + index + '][]');
                        $(this).find(".direction").attr('name', 'direction[' + index + '][]');
                        $(this).find(".barrier_material").attr('name', 'barrier_material[' + index + '][]');
                        $(this).find(".printing_option_check").attr('name', 'printing_option_check[' + index + '][]');
                        $(this).find(".board_id").attr('name', 'board_id[' + index + ']');
                        $(this).find(".checkbox1").attr('name', 'checkbox' + index);
                    });
                    let userId = {{ auth()->id() ?? 'null' }}; // get current user ID from Laravel
                    console.log("userId", userId)
                    if (checkDevID("22")) {
                        return
                    } else {
                        if (!error) {
                            if (userId != 54) {
                                $(this).unbind('submit').submit();
                            }
                        }
                    }
                });
            </script>

    @stop





