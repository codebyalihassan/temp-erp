@extends('voyager::master')
@php  $jobcardss=App\JobcardCostCalculator::first(); @endphp
@can('edit',$jobcardss)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
        output {
            width: 100%;
            height: 34px;
            padding: 6px 12px;
            border: 1px solid;
            border-radius: 4px;}
        label{
            color: black;
        }
        .chk{
            width: 12%;
            font-size: 15px;
        }
        .panel-body .select2-selection {
            border: 1px solid black;
        }
        .form-control {
            color: #76838f;
            background-color: #fff;
            background-image: none;
            border: 1px solid black;
            border-radius: 0px;
        }
        .btn_set{
            margin-top: 25%;
            font-size: 12px;
            padding: 6px 7px 6px 7px;
        }
        #errmsg
        {
            color: red;
            position: absolute;
        }
        input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .input[type="number"] {
            -moz-appearance: textfield;
        }
        .qtyss{
            color: green;
        }
        .font-weight-bold {
            font-weight: 500 !important;
            display: block;
            /* font-size: 14px; */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #check_img > ul {
            list-style-type: none;
        }

        #check_img > ul > li {
            display: inline-block;
        }

        #check_img > ul > li > input[type="checkbox"][id^="cb"] {
            display: none;
        }

        #check_img > ul > li > label {
            border: 1px solid #fff;
            padding: 8px;
            display: block;
            position: relative;
            /*margin: 10px;*/
            cursor: pointer;
        }

        label:before {
            background-color: white;
            color: white;
            content: " ";
            display: block;
            border-radius: 50%;
            border: 1px solid grey;
            position: absolute;
            top: -5px;
            left: -5px;
            width: 25px;
            height: 25px;
            text-align: center;
            line-height: 28px;
            transition-duration: 0.4s;
            transform: scale(0);
        }

        label img {
            height: 125px;
            width: 175px;
            transition-duration: 0.2s;
            transform-origin: 50% 50%;
        }

        :checked + label {
            border-color: #ddd;
        }

        /*:checked + label:before {*/
        /*    content: "✓";*/
        /*    background-color: green;*/
        /*    transform: scale(1);*/
        /*}*/

        :checked + label img {
            transform: scale(0.9);
            box-shadow: 0 0 5px #333;
            z-index: -1;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Jobcard Price Calculator
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-2"></div>
            <div class="col-md-8">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/jobcard-cost-calculators/'.$cost->id)}}" method="POST" enctype="multipart/form-data">                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        @method('put')
                        <div class="panel-body " >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Edit Jobcard Calculator Info</legend>
                            {{--<div class="row">--}}
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Quote#:<span class="color">*</span></label>
                                    <h4>{{sprintf('%04d',$cost->id)}}{{'-'}}{{date('Y-m')}}</h4>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label for="name" class="font-weight-bold"> Date:<span class="color">*</span></label>
                                    <input id="today" type="date" value="{{$cost->date}}" class="form-control" readonly name="job_date">
                                </div>
                            </div>




                            <div class="col-md-9">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                    <input type="text" id="job_name" value="{{$cost->jobname}}" required class="form-control" name="job_name" autocomplete="off" placeholder="Enter Job Name">
                                </div>
                            </div>
                            @php

                                $data=json_decode($cost->machine_name);
                                $array =json_decode($data);

                            @endphp
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Machines:</label>
                                    <select class="form-control select2" id="machine_name" name="machine_name">

                                        <option value="">Select Machine</option>
                                        @foreach($machines as $machine)
                                            <option value="{{$machine->baseprice}}" @if(@$array[0]->machine_name == $machine->id) selected @endif   >{{$machine->name." ".$machine->model}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Board/Paper:<span class="color">*</span></label>
                                    <select class="form-control select2 board" required id="board" name="board_id">
                                        <option readonly data-board="0" value="0">Select One</option>
                                        @foreach($boards as $board)
                                            <option @if(@$cost->board_id == $board->id) selected @endif data-board="{{$board->price}}" value="{{$board->id}}">{{$board->base_price_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            {{--                            TODO : inv table change--}}
                            <input type="hidden" id="exclude_from_gram">
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Gram:<span class="color">*</span></label>
                                    <input type="number" min="0" step="any" value="{{@$cost->gram}}" id="gram" placeholder="Enter Gram" class="form-control gram" required name="gram">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Pattern/Film:<span class="color">*</span></label>
                                    <select class="form-control select2" required id="pattern" name="pattern_id">
                                        <option readonly data-pattern="0" value="0">Select One</option>

                                        @foreach($patterns as $pattern)
                                            <option @if(@$cost->pattern_id == $pattern->id) selected @endif data-pattern="{{$pattern->price}}" value="{{$pattern->id}}">{{$pattern->base_price_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>


                            {{--                            <td class="ol" ><input type="number" class="ol" id="rpk" style="width: 100px;  border-width: 0px;" value="0"></td>--}}


                            <input type="hidden" name="fps" value="{{$cost->film_per_sqm}}" id="fps" >
                            <input type="hidden" name="rpk" id="rpk" value="{{$cost->rate_per_kg}}">






                            {{--                            <div id="hiddenDiv" >--}}
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Width :<span class="color">*</span></label>
                                    <input type="number" min="0" step="any" value="{{$cost->width}}"  required class="form-control hiddenDiv_ed " id="width" value="" name="width" placeholder="Enter Size in MM">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Cut Off:</label>
                                    <input type="number" min="0" step="any"  value="{{$cost->cutoff}}" required id="cutoff" class="form-control  hiddenDiv_ed" value="" name="cutoff" placeholder="Enter Size in MM">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Sqm:</label>
                                    <input type="number" step="any" readonly class="form-control font-weight-bold text-dark " value="{{$cost->sqm}}"  name="sqm" id="sqm_user" placeholder="">
                                    <input type="hidden" id="sqm" value="{{$cost->sqm}}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Quantity:<span class="color">*</span></label>
                                    <input type="number" min="0" step="any" required id="quantity" class="form-control hiddenDiv_ed"  value="{{$cost->quantity}}" name="quantity" placeholder="Enter Quantity">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Color:<span class="color">*</span></label>
                                    <select id="colorname" class="form-control"  name="colorname" required>
                                        <option value="">Choose an Color</option>
                                        <option value="1" @if(@$cost->colorname ==1) selected @endif>1</option>
                                        <option value="2" @if(@$cost->colorname ==2) selected @endif>2</option>
                                        <option value="3" @if(@$cost->colorname ==3) selected @endif>3</option>
                                        <option value="4" @if(@$cost->colorname ==4) selected @endif>4</option>
                                        <option value="5" @if(@$cost->colorname ==5) selected @endif>5</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Color Total:</label>
                                    <input type="number" step="any" class="form-control font-weight-bold text-dark " readonly value="{{$cost->sumcolor}}"  name="sumcolor" id="sumcolor" placeholder="">
                                </div>
                            </div>


                            {{--                            </div>--}}








                            <div class="col-md-6">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Box Per Sheet:</label>
                                    <input type="number" min="0" step="any" required class="form-control font-weight-bold text-dark box_per_sheet" value="{{$cost->box_per_sheet}}" name="box_per_sheet" id="box_per_sheet" placeholder="">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Rate Per SQM:</label>
                                    <input type="number" step="any" readonly class="form-control font-weight-bold text-dark " value="{{$cost->rate_per_sqm}}" name="rps" id="rps_user" placeholder="">
                                    <input type="hidden" step="any" readonly class="form-control font-weight-bold text-dark " value="{{$cost->rate_per_sqm}}"  id="rps" placeholder="">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Freight:</label>
                                    <input type="number" min="0" step="any" class="form-control font-weight-bold text-dark " value="{{$cost->freight}}"  name="freight" id="freight" placeholder="">
                                </div>
                            </div>     <div class="col-md-3">
                                <div class="form-group sx">
                                    <label class="font-weight-bold" for="name">LEMINATION EXPENSE :</label>
                                    <input type="text"  class="form-control" name="lemi_exp" value="{{$cost->lemi_exp}}" id="lemi_exp">
                                </div>
                            </div>


                            <div class="col-md-3">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Sheet Price Per Sqm:
                                        :</label>
                                    <input type="number" step="any" readonly class="form-control font-weight-bold text-dark " value="{{$cost->pricesqm}}"  name="pricesqm" id="pricesqm_user" placeholder="">
                                    <input type="hidden" step="any" readonly class="form-control font-weight-bold text-dark " value="{{$cost->pricesqm}}" id="pricesqm" placeholder="">
                                </div>
                            </div>



                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Rate Per Sheet:<span class="color">*</span></label>
                                    <input type="number" step="any" required id="rate_per_sheet_user" readonly class="form-control hiddenDiv_ed" value="{{$cost->rate_per_sheet}}" name="rate_per_sheet" placeholder="Enter ">
                                    <input type="hidden" step="any" required id="rate_per_sheet" readonly class="form-control hiddenDiv_ed" value="{{$cost->rate_per_sheet}}" placeholder="Enter ">
                                </div>
                            </div>


                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Total Cost including waste + packing :<span class="color">*</span><i class="fas fa-arrows-alt-h"></i></label>
                                    <input type="number" step="any" required id="total_waste_packing_cost_user" readonly class="form-control hiddenDiv_ed" value="{{$cost->total_waste_packing_cost}}" name="total_waste_packing_cost" placeholder="Enter Quantity">
                                    <input type="hidden" step="any" required id="total_waste_packing_cost" readonly class="form-control hiddenDiv_ed" value="{{$cost->total_waste_packing_cost}}" >
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Initial Charges:</label>
                                    <input type="number" step="any" class="form-control font-weight-bold text-dark " value="{{$cost->initial_cost}}" readonly  name="initial_cost" id="initial_cost" placeholder="">
                                </div>
                            </div>
                            {{--                            <div class="col-md-3">--}}
                            {{--                                <div class="form-group sx" >--}}
                            {{--                                    <label class="font-weight-bold" for="name">Job Card Color:</label>--}}
                            <input type="hidden" step="any" class="form-control font-weight-bold text-dark " readonly name="job_card_color" value="{{$cost->job_card_color}}" id="job_card_color" placeholder="">
                            <input type="hidden" step="any" class="form-control font-weight-bold text-dark " readonly name="no_of_color" value="{{$cost->colorname}}" id="no_of_color" placeholder="">
                            {{--                                </div>--}}
                            {{--                            </div>--}}
                            <div class="col-md-12">
                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Job Processing Data</h3>
                            </div>
                            <div class=" col-md-12">
                                <div class="form-check-inline" >

                                    <div class="col-md-12" style="font-size: x-small;" >

                                        {{--                                        <div class="col-md-12" style="padding: 8px;border-radius: 7px;color: white;margin: 10px">--}}
                                        {{--                                            <input type="checkbox" id="uvvarnish" name="uvvarnish" value="{{$jobcard_baseprices[0]}}">--}}
                                        {{--                                            <label for="uvvarnish" class="form-check-label chk">UV Varnish&ensp;&ensp;</label>--}}
                                        {{--                                            <input type="checkbox" id="specialuv"  name="specialuv" value="{{$jobcard_baseprices[1]}}">--}}
                                        {{--                                            <label for="specialuv" class="form-check-label chk"> Special UV &ensp;&ensp;</label>--}}
                                        {{--                                            <input type="checkbox" id="embose"  name="embose" value="{{$jobcard_baseprices[2]}}">--}}
                                        {{--                                            <label for="embose" class="form-check-label chk">Embose</label>--}}
                                        {{--                                            <input type="checkbox" id="die" name="die" value="{{$jobcard_baseprices[3]}}">--}}
                                        {{--                                            <label for="die" class="form-check-label chk">Die Cut</label>--}}
                                        {{--                                            <input type="checkbox" id="pasting" name="pasting" value="Panton">--}}
                                        {{--                                            <label for="pasting" class="form-check-label chk">Pasting</label>--}}
                                        {{--                                            <input type="checkbox" id="lem_exp" name="lem_exp" value="Panton">--}}
                                        {{--                                            <label for="lem_exp" class="form-check-label chk">Lemination Expense</label>--}}


                                        {{--                                        </div>--}}
                                        @php
                                            $a=array();
                                            array_push($a,$cost->uv_varnish);
                                            array_push($a,$cost->special_uv);
                                            array_push($a,$cost->emboss_cost);
                                            array_push($a,$cost->die_cost);
                                            array_push($a,$cost->pasting_cost);


                                        @endphp
                                        {{--                                        @dd($a)--}}
                                        @foreach($jobcard_baseprices as $key11=>$process)
                                            <label class="form-check-label chk">
                                                <input type="checkbox" @if($a[$key11]>0) checked @endif class="form-check-input job_process" id=""  value="{{$process->id}}" name="job_process[]"> <b>{{strtoupper($process->base_price_name)}}</b>
                                            </label>
                                        @endforeach


                                    </div>

                                </div>
                            </div>

                            <div class="col-md-12">
                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Cost/Quote Price</h3>
                            </div>
                            <div class="col-md-6 sx">
                                <div class="form-group sx" >
                                    <label class="font-weight-bold" for="name">Profit Margin:</label>
                                    <input type="number" step="any" class="form-control font-weight-bold text-dark " value="{{$cost->profit}}"  name="profit" id="profit" placeholder="">
                                </div>
                            </div>

                            <div class="col-md-6 sx">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Quote Price:<span class="color">*</span></label>
                                    <input type="number" step="any" readonly  class="form-control " id="quote_price" autocomplete="off" value="{{$cost->quote_price}}" required name="quote_price" placeholder="">
                                </div>
                            </div>



                            <div class="col-md-12">
                                <input type="hidden" name="uv_varnish" readonly value="{{$cost->uv_varnish}}" id="uv_varnish">
                                <input type="hidden" readonly name="special_uv" value="{{$cost->special_uv}}" id="special_uv">
                                <input type="hidden" readonly value="{{$cost->emboss_cost}}" name="emboss_cost" id="emboss_cost">
                                <input type="hidden" readonly value="{{$cost->die_cost}}" name="die_cost" id="die_cost">
                                <input type="hidden" readonly name="pasting_cost" value="{{$cost->pasting_cost}}" id="pasting_cost">
                                <input class="sheetcost" value="{{$cost->sheetcost}}" name="sheetcost" type="hidden"  readonly id="sheetcost">
                                <input type="hidden" readonly name="cost" value="{{$cost->cost}}" id="cost">
                                <input type="hidden" name="total_cost_of_sheet" value="{{$cost->total_cost_of_sheet}}" readonly id="total_cost_of_sheet">
{{--                                <input type="hidden" name="lemi_exp" value="{{$cost->lemi_exp}}" readonly id="lemi_exp">--}}


                                <hr>
                            </div>



                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary save">{{ __('Save Quote') }}</button>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    {{--// label script--}}
    <script>

        $('#machine_name').on('change',function () {



            var machine_name=$(this).val();

            var machine_name = jQuery.parseJSON(machine_name);
            if(machine_name!='') {
                $.each(machine_name, function (key, value) {
                    if (value.type == 'jobcard_initial') {
                        $('#initial_cost').val(value.price);

                    }

                    if (value.type == 'jobcard_color') {
                        $('#job_card_color').val(value.price);
                    }


                });
                $('#sumcolor').val(0);
                $('#colorname').prop('selectedIndex',0).trigger( "change" );
            }
            else {

                $('#job_card_color').val(0);
                $('#job_card_initial').val(0);
                $('#sumcolor').val(0);
                $('#colorname').prop('selectedIndex',0).trigger( "change" );


            }

        });
        $('#board').on('change',function () {
            var board=$(this).children('option:selected').data('board');
            $('#rpk').val(board);
            // alert(board);

            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();

        });    $('#pattern').on('change',function () {
            var pattern=$(this).children('option:selected').data('pattern');
// alert(pattern)
            $('#fps').val(pattern);

            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            total_cost_of_sheet();
            quote_price();

        });


        $('#box_per_sheet').on('keyup', function () {
            $('.job_process').each(function () {

                console.log($(this));
                var thiss=$(this);
                console.log(thiss);
                jobprocess(thiss);

            });
            var box_per_sheet=$(this).val();
            // $('.box_pe').html(box_per_sheet);
            sqm();
            sheetcost();
            // jobprocess(thiss);

            rps();
            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();
        });
        $('#freight').on('keyup', function () {
            if($(this).val()==''){

                $(this).val(0);
            }
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();
        });       $('#lemi_exp').on('keyup', function () {
            if($(this).val()==''){

                $(this).val(0);
            }
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();
        });       $('#profit').on('keyup', function () {

            quote_price();
        });
        $('#cutoff').on('keyup', function () {
            // alert('as');
            sqm();
            sheetcost();

            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();

        });
        $('#width').on('keyup', function () {
            sqm();
            sheetcost();

            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();
        });
        $('#gram').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();
        });
        $('#quantity').on('keyup', function () {
            $('.job_process').each(function () {

                console.log($(this));
                var thiss=$(this);
                console.log(thiss);
                jobprocess(thiss);

            });
            total_cost_of_sheet();
            quote_price();
        });

        $('#colorname').on('change',function () {
// alert('asd');
            var colornum=$(this).val();
            $('#no_of_color').val(colornum);

            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();

            total_cost_of_sheet();
            quote_price();
        });

        $('.job_process').click(function () {
            console.log($(this));
            var thiss=$(this);
            console.log(thiss);
            jobprocess(thiss);
        });



        function jobprocess(thiss){
            console.log(thiss);
            // alert('as');
            // $(this)=thiss;
            if (thiss.prop('checked') === true)
            {


                var item =thiss.val();

                // alert(ite);

                var label_processes = '<?php echo json_encode($jobcard_baseprices); ?>';

                console.log(item)
                console.log(label_processes);




                var obj = JSON.parse(label_processes);
                //
                var  data=  getObjectss(obj, 'id', item);
                console.log(data)
                var price=parseInt(data[0].price);
                //
                console.log(price)

                if (data[0].base_price_name === 'uv varnish')
                {
                    var sqm = parseFloat($('#sqm').val());
                    var uv_varnish = sqm * data[0].price;
                    $('#uv_varnish').val(uv_varnish.toFixed(2));
                }
                else if(data[0].base_price_name === 'special uv'){
                    var sqm = parseFloat($('#sqm').val());
                    var special_uv = sqm * data[0].price;
                    $('#special_uv').val(special_uv.toFixed(2));

                }   else if(data[0].base_price_name === 'EMBOSE'){
                    var quantity = parseInt($("#quantity").val());

                    var emboss_cost = 1 * data[0].price / 1000 + 1 * 200 / quantity;
                    // alert('as');
                    $('#emboss_cost').val(emboss_cost.toFixed(2));


                }   else if(data[0].base_price_name === 'DIE'){
                    var quantity = parseInt($("#quantity").val());

                    var die_cost = 1 * data[0].price / 1000 + 1 * 200 / quantity;

                    $('#die_cost').val(die_cost.toFixed(2));

                } else if(data[0].base_price_name === 'pasting'){

                    var quantity = parseInt($("#box_per_sheet").val());
// alert(pasting);
                    var pasting = quantity* data[0].price ;
                    $('#pasting_cost').val(pasting.toFixed(2));


                }

                else{


                }

            }
            else{



                var item =thiss.val();


                var label_processes = '<?php echo json_encode($jobcard_baseprices); ?>';

                console.log(item)
                console.log(label_processes);




                var obj = JSON.parse(label_processes);
                //
                var  data=  getObjectss(obj, 'id', item);
                console.log(data)
                var price=parseInt(data[0].price);
                //
                console.log(price)

                if (data[0].base_price_name === 'uv varnish')
                {

                    $('#uv_varnish').val(0);
                }
                else if(data[0].base_price_name === 'special uv'){
                    $('#special_uv').val(0);


                }   else if(data[0].base_price_name === 'EMBOSE'){
                    $('#emboss_cost').val(0);


                }   else if(data[0].base_price_name === 'DIE'){
                    $('#die_cost').val(0);


                } else if(data[0].base_price_name === 'pasting'){
                    $('#pasting_cost').val(0);


                }

                else{


                }

            }
            total_cost_of_sheet();
            quote_price();

        }
        function sqm() {
            var lenght = $('#cutoff').val();
            var width = $('#width').val();

            var sum = ((lenght / 1000) * (width / 1000));
// alert(sum);
            $('#sqm').val(sum);
            $('#sqm_user').val(sum.toFixed(3));
        }

        function sheetcost() {
            var gram = $('#gram').val();
            var sum = (39.38 * 39.38) * (gram / 15500);

            $('#sheetcost').val(sum);

        }

        function rps() {
            var rpkg = parseFloat($('#rpk').val());
            var sum = $('.sheetcost').val();

            var rps = (sum / 100) * rpkg;
            $('#rps').val(rps);
            $('#rps_user').val(rps.toFixed(2));
        }

        function pricesqm() {
            // alert('no')
            var rps = parseFloat($('#rps').val());

            var fps = parseFloat($('#fps').val());
            var freight = parseFloat($('#freight').val());
            var lemi_exp = parseFloat($("#lemi_exp").val());

            var total = lemi_exp+freight + fps  + rps;
            // alert(lemi_exp);
            $('#pricesqm').val(total);
            $('#pricesqm_user').val(total.toFixed(2));

        }

        function cost() {
            var sqm = parseFloat($('#sqm').val());
            var pricesqm = parseFloat($('#pricesqm').val());
            var total2 = (((sqm * pricesqm) * 5) / 100) + (sqm * pricesqm);
            $('#cost').val(total2);
        }

        function sumcolor() {
            var color = parseFloat($('#no_of_color').val());
            var color2 = parseFloat($('#job_card_color').val());

            var sumcolor = color *color2;
            // alert(sumcolor);

            $('#sumcolor').val(sumcolor.toFixed(2));
        }



        function total_cost_of_sheet() {
            var cost = ($("#cost").val());
            var sumcolor = ($("#sumcolor").val());
            var uv_varnish = ($("#uv_varnish").val());
            var special_uv = ($("#special_uv").val());
            var emboss_cost = ($("#emboss_cost").val());
            var die_cost = ($("#die_cost").val());
            var pasting_cost = ($("#pasting_cost").val());
            var profit = ($("#profit").val());
            var pricesqm = ($("#pricesqm").val());
            var rps = ($("#rps").val());
            var quantity = ($("#quantity").val());
            var total_cost_of_sheet = parseFloat(cost) + parseFloat(sumcolor) + parseFloat(uv_varnish) + parseFloat(special_uv) + parseFloat(emboss_cost) + parseFloat(die_cost) + parseFloat(pasting_cost);

            $('#total_cost_of_sheet').val(total_cost_of_sheet);


            var rate_per_sheet= parseFloat(total_cost_of_sheet)+(rps/quantity)+(pricesqm/quantity);

            $('#rate_per_sheet').val(rate_per_sheet);
            $('#rate_per_sheet_user').val(rate_per_sheet.toFixed(2));
            var box_per_sheet = $('.box_per_sheet').val();

            var total_waste_packing_cost = rate_per_sheet / box_per_sheet / 100 * 105;

            $('#total_waste_packing_cost').val(total_waste_packing_cost);
            $('#total_waste_packing_cost_user').val(total_waste_packing_cost.toFixed(2));


        }

        function quote_price() {
            var total_waste_packing_cost = $('#total_waste_packing_cost').val();
            var profit_percent = $('#profit').val();;
            var initial_cost = $('#initial_cost').val();
            var quantity = $('#quantity').val();

            console.log(total_waste_packing_cost , profit_percent ,initial_cost , quantity)
            total_waste_packing_cost= parseFloat(total_waste_packing_cost);
            initial_cost= parseFloat(initial_cost);
            var quote_price = ((total_waste_packing_cost * (profit_percent / 100)) + total_waste_packing_cost + (initial_cost / quantity));
// alert(quote_price);
            $('#quote_price').val(quote_price.toFixed(2));
        }
        function getObjectss(obj, key, val) {
            var objects = [];
            for (var i in obj) {
                if (!obj.hasOwnProperty(i)) continue;
                if (typeof obj[i] == 'object') {
                    objects = objects.concat(getObjects(obj[i], key, val));
                } else if (i == key && obj[key] == val) {
                    objects.push(obj);
                }
            }
            return objects;
        }
        function getObjects(obj, key, val) {
            var objects = [];
            for (var i in obj) {
                if (!obj.hasOwnProperty(i)) continue;
                if (typeof obj[i] == 'object') {
                    objects = objects.concat(getObjects(obj[i], key, val));
                } else if (i == key && obj[key] == val) {
                    objects.push(obj);
                }
            }
            return objects;
        }


    </script>
    {{--end label script--}}


@stop