@extends('voyager::master')
@php  $jobcardss=App\JobcardCostCalculator::first(); @endphp
@can('add',$jobcardss)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            .color {
                color: red;
            }

            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;
            }

            label {
                color: black;
            }

            .chk {
                width: 17%;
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

            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px 6px 7px;
            }

            #errmsg {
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

            .qtyss {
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
            }.row {
                 margin-right: 0px;
                 margin-left: 0px;
             }.row>[class*=col-] {
                  margin-bottom: 0px;
              }
            .finishing_heading{
                color: blue;
                font-weight: 900;
                font-size: 20px;
                line-height: 1;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add Jobcard Price Calculator
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url('admin/jobcard-cost-calculators')}}" method="POST"
                              enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            <div class="panel-body ">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style="">Add Jobcard Calculator Info</legend>
                                {{--<div class="row">--}}
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Quote#:<span
                                                    class="color">*</span></label>

                                            <h4 >{{sprintf('%04d',$quot_id+1)}}{{'-'}}{{date('Y-m')}}</h4>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name" class="font-weight-bold"> Date:<span
                                                    class="color">*</span></label>
                                            <input id="today" type="date" value="{{$cost->job_date}}" class="form-control"
                                                   readonly name="job_date">
                                        </div>
                                    </div>
                                </div>


                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                            <input type="text" id="job_name" readonly value="{{$cost->job_name}}" required class="form-control" name="job_name"
                                                   autocomplete="off" placeholder="Enter Job Name">
                                        </div>
                                    </div>


                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Board:<span
                                                    class="color">*</span></label>
                                            <select class="form-control select2 board" disabled required id="board" name="board_id">
                                                <option readonly data-board="0" value="">Select One</option>
                                                @foreach($boards as $board)
                                                    <option @if($cost->board==$board) selected @endif  data-length="{{$board->length}}" data-width="{{$board->width}}" data-price="{{$board->price}}" data-name="{{$board->name}}"
                                                             value="{{$board->id}}">{{$board->name}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Length:</label>
                                            <input type="number" min="0" step="any" required id="length"
                                                   class="form-control  hiddenDiv_ed" value="{{$cost->length}}" readonly value="" name="length"
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Width :<span
                                                    class="color"></span></label>
                                            <input type="number" min="0" step="any" value="{{$cost->width}}" readonly required class="form-control hiddenDiv_ed "
                                                   id="width"  name="width" >
                                        </div>
                                    </div>

                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Unit Quantity:<span
                                                    class="color">*</span></label>
                                            <input type="number" step="any" min="0" required id="quantity"
                                                   class="form-control hiddenDiv_ed" readonly value="{{$cost->quantity}}"  name="quantity"
                                                   placeholder="Enter Quantity">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group sx">
                                            <label class="font-weight-bold" for="name">Up's on Sheet:<span
                                                    class="color">*</span></label>
                                            <input type="number" step="any" min="0" required
                                                   class="form-control font-weight-bold text-dark box_per_sheet"
                                                   name="box_per_sheet" readonly  value="{{$cost->box_per_sheet}}" id="ups_per_sheet" placeholder="">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Sheet Quantity:</label>
                                            <input type="number" step="any" min="0" required id="sheet_quantity"
                                                   class="form-control hiddenDiv_ed" value="{{$cost->sheet_quantity}}" readonly value="" name="sheet_quantity"
                                                   placeholder="Enter Quantity">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Machines:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" disabled required id="machine_name" name="machine_name">

                                            <option value="">Select Machine</option>
                                            @foreach($machines as $machine)
                                                <option @if($cost->machine_name==$machine->id) selected @endif data-color="{{$machine->color}}" value="{{$machine->id}}" data-name="{{$machine->name}}" data-setup_charges="{{$machine->setup_charges}}"  data-printing_charges="{{$machine->printing_charges}}">{{$machine->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Color:<span
                                                class="color">*</span></label>
                                                 <input type="text" step="any" min="0" required id="sheet_quantity"
                                                          class="form-control hiddenDiv_ed" value="{{$cost->machine->color}}/{{$cost->colorname}}" readonly value="" name="sheet_quantity"
                                                          placeholder="Enter Quantity">
                                    </div>
                                </div>





                                {{--                                </div>--}}
                                {{--                            </div>--}}
                                <div class="col-md-12">
                                    <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;color: black;font-weight: bold;text-transform: math-auto;">Job
                                        Processing Data</h3>
                                </div>
                                @php
                                $finishing=json_decode($cost->job_process);
                                @endphp
{{--                                @dd($finishing)--}}
                                <div class=" col-md-12">
                                    <div class="form-check-inline">

                                        <div class="col-md-12" style="font-size: x-small;">


                                            <h4 class="finishing_heading">Finishing</h4>
                                            <label class="form-check-label chk">
                                                <input type="checkbox"  data-name="OverAll Matte"   @if(in_array(1,$finishing )) checked @endif disabled  data-setup_charges="{{\App\ClearImageBasePrice::getValueById(1)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(1)->price_per_1k}}" class="form-check-input job_process finishing" id=""
                                                       value="1" name="job_process[]">
                                                <b>OverAll Matte</b>
                                            </label>    <label class="form-check-label chk">
                                                <input type="checkbox" data-name="OverAll Gloss" @if(in_array(2,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(2)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(2)->price_per_1k}}" class="form-check-input job_process finishing" id=""
                                                       value="2" name="job_process[]">
                                                <b>OverAll Gloss</b>
                                            </label>    <label class="form-check-label chk">
                                                <input type="checkbox" data-name="OverAll Soft" @if(in_array(3,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(3)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(3)->price_per_1k}}" class="form-check-input job_process finishing" id=""
                                                       value="3" name="job_process[]">
                                                <b>OverAll Soft</b>
                                            </label>
                                            <h4 class="finishing_heading">Extra Finishing</h4>
                                            <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Spot Gloss" @if(in_array(13,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(13)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(13)->price_per_1k}}" class="form-check-input job_process extra_finishing" id=""
                                                       value="13" name="job_process[]">
                                                <b>Spot Gloss</b>
                                            </label>    <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Raised Gloss" @if(in_array(14,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(14)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(14)->price_per_1k}}"  class="form-check-input job_process extra_finishing" id=""
                                                       value="14" name="job_process[]">
                                                <b>Raised Gloss</b>
                                            </label>
                                            <h4 class="finishing_heading">Extra's</h4>

                                            <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Side Pasting" @if(in_array(15,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(15)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(15)->price_per_1k}}" class="form-check-input job_process extra_side" id=""
                                                       value="15" name="job_process[]">
                                                <b>Side Pasting</b>
                                            </label>
                                            <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Auto Lock + Side" @if(in_array(16,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(16)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(16)->price_per_1k}}" class="form-check-input job_process extra_side" id=""
                                                       value="16" name="job_process[]">
                                                <b>Auto Lock + Side </b>
                                            </label>
                                            {{--                                        <h4>Folding Gluing</h4>--}}

                                            <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Die Cutting" @if(in_array(7,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(7)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(7)->price_per_1k}}" class="form-check-input job_process extra_cut" id=""
                                                       value="7" name="job_process[]">
                                                <b>Die Cutting</b>
                                            </label>
                                            <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Embossing" @if(in_array(9,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(9)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(9)->price_per_1k}}" class="form-check-input job_process extra_cut" id=""
                                                       value="9" name="job_process[]">
                                                <b>Embossing</b>
                                            </label>
                                            <label class="form-check-label chk">
                                                <input type="checkbox" data-name="Foil Stamping" @if(in_array(11,$finishing )) checked @endif disabled data-setup_charges="{{\App\ClearImageBasePrice::getValueById(11)->setup_charges}}"  data-price1k="{{\App\ClearImageBasePrice::getValueById(11)->price_per_1k}}" class="form-check-input job_process extra_cut" id=""
                                                       value="11" name="job_process[]">
                                                <b>Foil Stamping</b>
                                            </label>



                                        </div>

                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;color: black;font-weight: bold;text-transform: math-auto;">Calculation BreakDown
                                    </h3>
                                </div>
                                <div class="row board_section">
                                </div>
                                <div class="row machine_section">
                                </div>
                                <div class="row finihing_section">
                                    <div class="finishing_sec2">
                                    </div>
                                    <div class="finishing_sec3">
                                    </div>
                                    <div class="finishing_sec4">
                                    </div>
                                    <div class="finishing_sec5">
                                    </div>
                                    <div class="finishing_sec6">
                                    </div>
                                    <div class="finishing_sec7">
                                    </div>
                                    <div class="finishing_sec8">
                                    </div>
                                    <div class="finishing_sec9">
                                    </div>
                                    <div class="finishing_sec10">

                             @php
$calculation_view1=json_decode($cost->calculation_view1);
$calculation_view2=json_decode($cost->calculation_view2);
$calculation_view3=json_decode($cost->calculation_view3);
                             @endphp

{{--                                        @dd($calculation_view1)--}}
                @foreach($calculation_view1 as $keycheck=> $dt)

                                            <div class="row check">
                                                @if($dt!="Embose Tooling Charges" && $dt!="Die Tooling Charges" && $dt!="Setup Sheet" )
                                                    <div class="col-md-5">
                                                        <input type="text" name="check1[]" step="any" min="0" required="" style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" value="{{$dt}}">
                                                    </div>

                                                @else
                                                <div class="col-md-4">
                                                    <input type="text" name="check1[]" step="any" min="0" required="" style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" value="{{$dt}}">
                                                </div>
                                                <div class="col-md-1">
                                                    <input type="text" step="any" min="0" required="" name="embose_tool" id="embose_tool" style="  width:64px" class="form-control hiddenDiv_ed" readonly value="@if($dt=="Setup Sheet") {{$cost->setup_sheet}} @elseif($dt=="Die Tooling Charges"){{$cost->die_tool}} @elseif($dt=="Embose Tooling Charges")  {{$cost->embose_tool}} @endif	">
                                                </div>
                                                @endif
                                                <div class="col-md-4">
                                                    <input type="text" name="check2[]" step="any" min="0" required="" style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly="" value="{{$calculation_view2[$keycheck]}}">
                                                </div>
                                                <div class="col-md-3">
                                                    <input type="text" name="check3[]" step="any" min="0" required="" id="embose_result" style=" border: 1px; background: white; " class="form-control hiddenDiv_ed total_price" readonly="" value="{{$calculation_view3[$keycheck]}}">
                                                </div>
                                            </div>

                @endforeach





                                        <div class="row check">
                                            <div class="col-md-7">

                                            </div>
                                            <div class="col-md-2">
                                                Total Price
                                            </div>

                                            <div class="col-md-3">
                                                <input type="text" step="any" min="0" readonly required=""  name="total_price" id="total_price" style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly="" value="{{@$cost->total_price}}">
                                            </div>
                                        </div>
                                        <div class="row check">
                                            <div class="col-md-7">

                                            </div>
                                            <div class="col-md-2">
                                                Unit Price
                                            </div>

                                            <div class="col-md-3">
                                                <input type="text" step="any" min="0" readonly required="" name="unit_price" id="unit_price" style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly="" value="{{@$cost->unit_price}}">
                                            </div>
                                        </div>
                                    </div>

                                </div>




                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary save">{{ __('Save Quote') }}</button>
                                </div>
                                <input type="hidden" value="250" id="defaultsheet" name="setup_sheet">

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
        $('#board').on('change', function () {
            board();
            refresh();
        });
        $('#die_tool').on('keyup', function () {
            var val_die=$(this).val();
            $('#die_result').val(val_die);
            refresh();
        });
        $('#embose_tool').on('keyup', function () {
            var val_embose=$(this).val();
            $('#embose_result').val(val_embose);
            refresh();

        });
        $(document).on('keyup','#inputsheet',function () {

            var val_total=$(this).val();
            $('#defaultsheet').val(val_total);
            last_append_view();

            refresh();


        });

        $('#machine_name').on('change', function () {
            var color = $('#machine_name').children('option:selected').data('color');
            $('#colorname').empty();
            $('#colorname').append("<option value='0'>"+color+" / 0</option>");
            $('#colorname').append("<option value='"+color+"'>"+color+" / "+color+"</option>");
            machine();
        });
        $('#colorname').on('change', function () {
            // alert('as');
            machine();
            refresh();
        });

        $('#quantity').on('keyup', function () {
            calculate_sheet();
            board();
            machine();
            refresh();
        });
        $('#ups_per_sheet').on('keyup', function () {
            calculate_sheet();
            board();
            machine();
            refresh();

        });




        function board(){
            var price= $('#board').children('option:selected').data('price');
            var length=$('#board').children('option:selected').data('length');
            var width= $('#board').children('option:selected').data('width');
            var name=$('#board').children('option:selected').data('name')
            var board_value=$('#board').children('option:selected').val();
            $('#width').val(width);
            $('#length').val(length);
            if(board_value!=0){
                $('.board_section').empty();
                var sheet_qty=$('#sheet_quantity').val();
                var total=sheet_qty*price;
                var val2=sheet_qty+" x "+price;
                append_view(name,val2,total.toFixed(2),'board_section');
            }else{
                $('.board_section').empty();
            }
        }
        function machine(){
            var color = $('#machine_name').children('option:selected').data('color');
            var setup_charges =$('#machine_name').children('option:selected').data('setup_charges');
            var printing_charges = $('#machine_name').children('option:selected').data('printing_charges');
            var name=$('#machine_name').children('option:selected').data('name');
            var machine_value=$('#machine_name').val();
            $('.machine_section').empty();


            if(machine_value!=0){
                $('.machine_section').empty();
                var sheet_qty=$('#sheet_quantity').val();
                var color_value=$('#colorname').children('option:selected').val();
                var val2=setup_charges+" +  ("+printing_charges/1000+"  x "+sheet_qty+" )";
                var val1=name+" "+color+"/"+color_value;
                var total=setup_charges+((printing_charges/1000)*sheet_qty);
                append_view(val1,val2,total.toFixed(2),'machine_section');

            }else{
                $('.machine_section').empty();

            }
        }
        function calculate_sheet(){
            var ups=$('#ups_per_sheet').val();
            var quantity=$('#quantity').val();
            var value=quantity/ups;
            $("#sheet_quantity").val(value.toFixed(0));
        }
        function refresh(){
            finishing_check();
            extra_finishing();
            extra_cut();
            extra_side();
            total();
        }
        function finishing_check(){
            var classname="finishing_sec2";
            $('.'+classname).empty();

            $('.finishing').each(function() {
                var isChecked = $(this).prop('checked');

                if (isChecked) {
                    var name=$(this).data('name');
                    var setup_charges=$(this).data('setup_charges');
                    var price1k=$(this).data('price1k');
                    var sheet_qty=$('#sheet_quantity').val();
                    var val2=setup_charges+" +  ("+price1k/1000+"  x "+sheet_qty+" )";
                    var total=setup_charges+((price1k/1000)*sheet_qty);
                    append_view(name,val2,total.toFixed(2),classname);
                } else {
                    // console.log("Element is not checked.");
                }
            });

        }
        function extra_finishing(){
            var classname="finishing_sec3";
            $('.'+classname).empty();
            $('.extra_finishing').each(function() {
                var isChecked = $(this).prop('checked');

                if (isChecked) {
                    var name=$(this).data('name');
                    var setup_charges=$(this).data('setup_charges');
                    var price1k=$(this).data('price1k');
                    var sheet_qty=$('#sheet_quantity').val();
                    var val2=setup_charges+" +  ("+price1k/1000+"  x "+sheet_qty+" )";
                    var total=setup_charges+((price1k/1000)*sheet_qty);
                    append_view(name,val2,total.toFixed(2),classname);
                } else {
                    console.log("Element is not checked.");
                }
            });

        }
        function extra_cut(){
            var classname="finishing_sec4";
            $('.'+classname).empty();

            $('.extra_cut').each(function() {
                var isChecked = $(this).prop('checked');

                if (isChecked) {
                    var name=$(this).data('name');
                    var setup_charges=$(this).data('setup_charges');
                    var price1k=$(this).data('price1k');
                    var sheet_qty=$('#sheet_quantity').val();
                    var val2=setup_charges+" +  ("+price1k/1000+"  x "+sheet_qty+" )";
                    var total=setup_charges+((price1k/1000)*sheet_qty);
                    append_view(name,val2,total.toFixed(2),classname);
                } else {
                    // console.log("Element is not checked.");
                }
            });
        }
        function extra_side(){
            var classname="finishing_sec5";
            $('.'+classname).empty();
            $('.extra_side').each(function() {
                var isChecked = $(this).prop('checked');

                if (isChecked) {
                    var name=$(this).data('name');
                    var setup_charges=$(this).data('setup_charges');
                    var price1k=$(this).data('price1k');
                    var sheet_qty=$('#quantity').val();
                    var val2=setup_charges+" +  ("+price1k/1000+"  x "+sheet_qty+" )";
                    var total=setup_charges+((price1k/1000)*sheet_qty);
                    append_view(name,val2,total.toFixed(2),classname);
                } else {
                    console.log("Element is not checked.");
                }
            });

        }


        function total() {
            var total=0;
            $('.total_price').each(function () {
                total=parseFloat(total)+parseFloat($(this).val());
            });
            // alert(total);
            $('#total_price').val(total.toFixed(2));
            var qty= $('#quantity').val();
            var  unit_price=parseFloat(total)/parseInt(qty);
            $('#unit_price').val(unit_price.toFixed(3));



        }

        $('.finishing').on('click',function(){
            if(this.checked==true){
                $('.finishing').prop( "checked", false);
                $(this).prop( "checked", true);
                refresh();
            }else{
                refresh();
            }
        });
        $('.extra_side').on('click',function(){
            if(this.checked==true){
                $('.extra_side').prop( "checked", false);
                $(this).prop( "checked", true);
                refresh();
            }else{
                refresh();
            }
        });
        $('.extra_finishing').on('click',function(){
            if(this.checked==true){
                refresh();
            }else{
                refresh();
            }
        });
        $('.extra_cut').on('click',function(){

            if(this.checked==true){
                refresh();
            }else{
                refresh();
            }
        });




        function append_view(val1,val2,val3,types,types2){

            $("."+types).append('   <div class="row '+types2+'"> <div class="col-md-5"> <input  type="text" step="any" name="check1[]"  min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly value="'+val1+'" > </div> <div class="col-md-4"> <input  type="text" step="any" name="check2[]" min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly value="'+val2+'" > </div> <div class="col-md-3"> <input  type="text" step="any" min="0" required  style=" border: 1px; background: white; " name="check3[]" class="form-control hiddenDiv_ed total_price" readonly value="'+val3+'" > </div></div>');
            last_append_view();


        }
        function last_append_view(){

            $('.finishing_sec9').empty();
            var sheet_qty=$('#sheet_quantity').val();
            var qty= $('#quantity').val();
            var boxes={{\App\ClearImageBasePrice::getValueById(18)->price_per_1k}};
            var striping={{\App\ClearImageBasePrice::getValueById(17)->price_per_1k}};
            var total1=qty*(boxes/1000);
            var total2=sheet_qty*(striping/1000);

            append_view2('Boxes',(boxes/1000)+' x '+qty+'',total1.toFixed(2),'finishing_sec9');
            append_view2('Striping',(striping/1000)+' x '+sheet_qty+'',total2.toFixed(2),'finishing_sec9');

            var price=$('.board').children('option:selected').data('price');
            var  defaultval=$('#defaultsheet').val();
            var total=defaultval*price;
            append_view3('Setup Sheet',defaultval,defaultval+' x '+price+'',total.toFixed(2),'inputsheet');


        }
        function append_view2(val1,val2,val3,types,types2){

            $("."+types).append('   <div class="row '+types2+'"> <div class="col-md-5"> <input  type="text" name="check1[]" step="any" min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly value="'+val1+'" > </div> <div class="col-md-4"> <input   type="text" step="any" min="0" required  style=" border: 1px; background: white;" class="form-control hiddenDiv_ed" name="check2[]" readonly value="'+val2+'" > </div> <div class="col-md-3"> <input  type="text" step="any" min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed total_price" name="check3[]" readonly value="'+val3+'" > </div></div>');
        }

        function append_view3(val1,val2,val3,val4,inputid=""){

            $(".finishing_sec9").append('   <div class="row check"> <div class="col-md-4"> <input name="check1[]" type="text" step="any" min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed"  value="'+val1+'" > </div><div class="col-md-1"> <input  type="text" step="any" min="0"   required id="'+inputid+'"  style="  width:64px" class="form-control hiddenDiv_ed" id="setup_sheet"  value="'+val2+'" > </div> <div class="col-md-4"> <input  name="check2[]" type="text" step="any" min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed" readonly value="'+val3+'" > </div> <div class="col-md-3"> <input  type="text" step="any" min="0" required  style=" border: 1px; background: white; " class="form-control hiddenDiv_ed total_price" name="check3[]" readonly value="'+val4+'" > </div></div>');
        }















    </script>
    {{--end label script--}}


@stop
