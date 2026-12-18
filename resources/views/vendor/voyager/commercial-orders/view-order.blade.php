@extends('voyager::master')
@php  $jobcardss=new App\Pdf(); @endphp
@can('add',$jobcardss)
    @section('css')

        <style>
            .sample_image {
                position: relative;
            }

            .image_remove {
                position: absolute;
                right: 10px;
                top: -12px;
                background-color: transparent;
                border: none;
                color: red;
                font-size: 30px;
            }

            li {
                font-size: 15px;
            }

            label {
                font-size: 17px;
            }

            #custom-loader {
                display: none;
                position: fixed;
                top: 40%;
                left: 45%;
                transform: translate(-50%, -50%);
                z-index: 100;
                animation: spin 1.5s linear infinite; /* Animation */

            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }
        </style>
    @stop

    @section('content')
        <html lang="en" dir="ltr">
        @include('vendor.voyager.us_customer_order_leatest.head')
        <body>
        <div id="custom-loader">
            <img src="{{voyager_asset('images/logo-icon.png')}}" alt="Voyager Loader">
        </div>


            <?php
            $commercial_order = json_decode($invoice->json);
            ?>
        <div class="col-md-10 col-md-offset-1"
             style="background-color: white;border-radius: 30px;margin-top: 52px">
            <legend style="padding-left: 20px;padding: 11px" class="" style="">View Order</legend>
            <div class="row" style="display:flex;align-items:center">
                <div class="col-md-4 col-xs-4 col-sm-4">
                    <label>Company Name</label>
                    <select class="form-control select2 customer_id" id="customer_id"
                            style="font-weight: bold;background-color: #F7F7F9 !important" disabled
                            name="customer_id" required>
                        <option value="">Select One</option>
                        @foreach($customers as $customer)
                            @if(@$commercial_order->customer_id == $customer->id)
                                <option selected>{{$customer->company_name}}
                                    <span style="font-weight: bold;margin-right: 10px">({{$customer->address}} , {{$customer->street}} , {{$customer->city}}, {{$customer->state}}, {{$customer->zipcode}})</span>
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-xs-4 col-sm-4">
                    <label>Sales Representative</label>
                    <select class="form-control select2" name="sale_representative_id"
                            required disabled>
                        <option readonly value="">Select One</option>
                        @foreach($sale_represents as $sale_represent)
                            @if(@$commercial_order->sale_represent_id == $sale_represent->id)
                                <option selected>{{$sale_represent->name}}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-xs-4 col-sm-4">
                    <label>Date</label>
                    <input type="date" class="form-control" value="{{@$commercial_order->date}}"
                           name="job_date" required readonly>
                </div>
            </div>


            <table class="table table-striped fulltable" id="myTable" style="background-color: white">
                <tbody id="acc_table">
                @foreach($invoice->estimate_detail as $key => $estimate_detail)
                    @if(@$estimate_detail_id && $estimate_detail_id !== $estimate_detail->id)
                        @continue
                    @endif
                        <?php
                        $order = json_decode($estimate_detail->json);
                        $subcategory = App\CommercialOrderCategory::with("detail")->find($order->sub_category_id);
                        ?>
                    <tr class="count">
                        <td>
                            {{--                                        @if($key == 0)--}}
                            <div class="col-md-12">
                                <h3 class=" "
                                    style="padding: 8px;margin-left:-16px;padding-left:44px;font-size:20px;border-radius: 26px;background-color: rgb(222, 222, 222);display: flex;justify-content: space-between">
                                    Project {{$key+1}}
                                </h3>
                            </div>
                            <div style="margin-top: 100px">
                                <div class="main_boxes opacity newOp main3"
                                     style="display: flex; margin: auto; justify-content: center; gap: 20px;">
                                    <div class="sub_selected" style="width: 100%">
                                        <div class="sinalite-project"
                                             style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; padding: 0px 80px;">
                                            <div class="opacity newOp  " style="width: 50%;">
                                                <div style="display: flex; gap: 30px;"><img alt="abcd"
                                                                                            src="/img/sinalite.png"
                                                                                            style="width: 159px; height: 111px;">
                                                    <div class="headings"><p>Project</p><span>Commercial Order</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="append-category">
                                                <div class="sinalite_category_type1"
                                                     style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">
                                                    <div class="sub_main_boxes2 newOp"
                                                         style="display: flex; align-items: center; justify-content: space-between;">
                                                        <div class="cards">
                                                            <img src="/storage/{{@$subcategory->img}}" alt="box1"
                                                                 class="imagesection"
                                                                 style="width: 132px; height: 110px;">
                                                        </div>
                                                        <div class="dimension_append" style="display: flex">
                                                            <div class="form-group" style="display: flex">
                                                                <div>
                                                                    <h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                                                        Type:</h4>
                                                                </div>
                                                                <select class="form-control"
                                                                        style="margin-left: 10px" disabled>
                                                                    @if(@$subcategory->detail && $subcategory->detail->count())
                                                                        @foreach(@$subcategory->detail->pluck("name","sinalite_id")->toArray() as $sinalite_category_id => $sinalite_category_name)
                                                                            @if($order->board_id == $sinalite_category_id)
                                                                                <option
                                                                                    selected>{{$sinalite_category_name}}</option>
                                                                            @endif
                                                                        @endforeach
                                                                    @endif
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="processing_data_section">


                                    <div class="MuiBox-root css-1opm0co"
                                         style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                            <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                                                Project Details</h5></div>
                                    </div>
                                        <?php


                                        $shipTo = \App\Models\CustomerShipTo::where("id", $order->shipping_id)->first();

                                        $productData = get_object_vars(json_decode($order->product_data));
                                        $qtyOptions = get_object_vars($productData["qty"]);
                                        arsort($qtyOptions);


                                        $selectedQty = (int)$estimate_detail->unit_quantity;
                                        $selectedQtyKey = 0;
                                        foreach ($qtyOptions as $qtyOptionKey => $qtyVal) {
                                            if ((int)$qtyVal == $selectedQty) {
                                                $selectedQtyKey = $qtyOptionKey;
                                                break;
                                            }
                                        }

                                        $selectedTierIndex = 0;
                                        $skuQty = json_decode($order->sku_qty);
                                        foreach ($skuQty as $skuQtyKey => $skuQtyVal) {
                                            if ($skuQtyVal == $selectedQtyKey) {
                                                $selectedTierIndex = $skuQtyKey;
                                                break;
                                            }
                                        }
                                        ?>
                                    <div class="sku-table">
                                        <div class="col-md-12">
                                            <div class="row">
                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                    <label>Shipping Address</label>
                                                    <select class="form-control ship_tos" name="shipping_id[]" disabled>
                                                        @if($shipTo)
                                                            <option>{{"{$shipTo->company_name} ({$shipTo->address} , {$shipTo->street} , {$shipTo->city}, {$shipTo->state}, {$shipTo->zipcode})"}}</option>
                                                        @endif
                                                    </select>
                                                </div>

                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <div class="row">
                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                    <label>Project Name</label>
                                                    <input type="text" class="form-control project_name"
                                                           value="{{$order->project_name}}"
                                                           required
                                                           name="job_name[]" disabled>
                                                </div>
                                                @for($i = 1; $i <= 3; $i++)
                                                    @if($i == ($selectedTierIndex + 1))
                                                        <div class="col-md-6 col-xs-6 col-sm-6">
                                                            <label>Quantity</label>
                                                            <select class="qty form-control sku_qty{{$i}} sku_qty_a"
                                                                    required
                                                                    name="sku_qty{{$i}}[]"
                                                                    disabled>
                                                                @foreach($qtyOptions as $optionKey => $optionVal)
                                                                        <?php $selected = $skuQty[$i - 1] == $optionKey; ?>
                                                                    @if($selected)
                                                                        <option>{{$optionVal}}</option>
                                                                    @endif
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    @endif
                                                @endfor
                                            </div>
                                        </div>
                                    </div>
                                    <div class="MuiBox-root css-1opm0co"
                                         style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                            <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                                                Product Material & Finishing Details</h5></div>
                                    </div>

                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="form-group" style="display: flex">

                                                <div class="col-md-6 col-xs-6 col-sm-12 all_append">

                                                    @foreach($estimate_detail->finishes as $finishesKey => $finishesVal)
                                                        <div class="form-group" style="display: flex">
                                                            <div>
                                                                <h4 style="text-transform: capitalize;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0; border-radius: 10px;">{{str_replace("_"," ",$finishesKey)}}</h4>
                                                            </div>
                                                            <select class="form-control" required
                                                                    style="margin-left: 10px" disabled>
                                                                <option>{{$finishesVal["name"]}}</option>
                                                            </select>
                                                        </div>
                                                    @endforeach

                                                </div>

                                            </div>
                                        </div>

                                    </div>

                                    @if(@$createWorkOrder || @$editPDF)
                                        <div class="col-md-12">
                                            <h3 class=" "
                                                style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">
                                                Work Order Detail</h3>
                                        </div>
                                        @if(@$createWorkOrder)
                                            @if(!$estimate_detail->pdf_id || $estimate_detail->pdf_status == 1)
                                                <form class="create-work-order-form"
                                                      action="{{url("/admin/commercial-orders/store-work-order/{$invoice->id}")}}"
                                                      method="post">
                                                    @csrf
                                                    <input type="hidden" name="estimate_detail_id"
                                                           value="{{$estimate_detail->id}}">
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="font-weight-bold" for="name">Designer:<span
                                                                    class="color">*</span></label>
                                                            <select class="form-control " required name="designer_name">
                                                                <option value="">Select Designer</option>
                                                                @foreach($users as $user)
                                                                    <option
                                                                        @if(@$estimate_detail->pdf_main->designer_name == $user->id) selected @endif value="{{$user->id}}">{{$user->name}}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-9">
                                                        <div class="form-group">
                                                            <label class="font-weight-bold" for="name">Design
                                                                Attributes:<span class="color">*</span></label>
                                                            <textarea rows="5" required name="design_attribute"
                                                                      class="form-control">{{@$estimate_detail->pdf_main->design_attribute}}</textarea>
                                                        </div>
                                                    </div>
                                                    <center>
                                                        <button class="btn btn-success">Submit</button>
                                                    </center>
                                                </form>
                                            @else
                                                <h1 style=" color: green; text-align: center; font-size: 23px; "> Work
                                                    Order
                                                    Created Succesfully</h1>
                                                <center><a href="{{url("/admin/pdfs")}}" class="btn btn-success">View
                                                        Work
                                                        Order</a></center>
                                            @endif
                                        @else
                                            <form action="{{url("/admin/pdfs/{$estimate_detail->pdf_main->serial}")}}"
                                                  method="POST" enctype="multipart/form-data">
                                                @csrf
                                                @method("PUT")
                                                <div class="col-md-12 fire" id="fire" data-dir="commercial-orders">
                                                    <label class="font-weight-bold col-md-5">File: </label>
                                                    <div class="progress  col-md-6 prog_set" id="">
                                                        <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                                  id='progressBar'></progress>  
                                                    </div>
                                                    <input id="po_attachment" type="file"
                                                           max="1" class="form-control firebase-upload-file" accept="application/pdf"
                                                           name="">
                                                           <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                                    <input type="hidden" name="file" id="upic0" class="image-url-input">
                                                    <input type="hidden" name="type" value="2">
                                                </div>
                                                <div class="col-md-12">
                                                    <label>
                                                        <input type="checkbox" required="" value="1"
                                                               name="checkboxcheck"> I can see the Dieline If there is
                                                        any mistake in the design, it will cost 5000 points</label>

                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label class="font-weight-bold" for="name">Design
                                                                Attributes:<span class="color">*</span></label>
                                                            <textarea rows="5" name="design_attribute"
                                                                      class="form-control"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="panel-footer">
                                                        <button type="submit" class="btn btn-primary save">Save</button>
                                                    </div>
                                                </div>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <br>
            <br>
            <br>
        </div>
        @stop
        @else
            @include('vendor.voyager.errors.authenticate_error')
        @endcan
        @section('javascript')
    @stop

