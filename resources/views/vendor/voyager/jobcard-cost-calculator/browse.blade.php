@extends('voyager::master')
@php  $jobcardss=App\JobcardCostCalculator::first(); @endphp
@can('browse',$jobcardss)
    <style>
        /*.bg-new{*/
        /*border-left: 6px solid red;*/
        /*background-color: lightgrey;*/
        /*}*/
        /*label{*/
        /*color: #0c0c0c;*/
        /*}*/
        .page-title {
            display: inline-block;
            font-size: 18px;
            line-height: 43px;
            margin-top: 3px;
            color: #555;
            position: relative;
            padding-left: 75px;
            font-weight: 700;
            margin-right: 20px;
        }

        .voyager .app-footer {
            opacity: .7;
            color: #353d47;
            width: 100%;
            text-align: right;
            padding: 10px 0;
            background: #fff;
            left: 0;
            display: none;
        }



        /*.bl{*/
        /*    background-color: #caedff !important;*/
        /*}*/

        /*tr , th, td{*/
        /*    border:1.5px solid black !important;*/
        /*}*/
        .ol{
            background-color: #f1d1ad !important;
            color: black !important;
        }
        [data-tip] {
             position:relative;

         }
        [data-tip]:before {
            content:'';
            /* hides the tooltip when not hovered */
            display:none;
            content:'';
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-bottom: 5px solid #1a1a1a;
            position:absolute;
            top:30px;
            left:35px;
            z-index:8;
            font-size:0;
            line-height:0;
            width:0;
            height:0;
        }
        [data-tip]:after {
            display:none;
            content:attr(data-tip);
            position:absolute;
            top:35px;
            left:0px;
            padding:5px 2px;
            background:#1a1a1a;
            color:#fff;
            z-index:9;
            font-size: 0.75em;
            height:20px;
            line-height:18px;
            -webkit-border-radius: 3px;
            -moz-border-radius: 3px;
            border-radius: 3px;
            white-space:nowrap;
            word-wrap:normal;
        }
        [data-tip]:hover:before,
        [data-tip]:hover:after {
            display:block;
        }

    </style>

@section('page_header')

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="fa-solid fa-calculator"></i>
                    COST CALCULATOR
                </p>
                <a href="{{url('admin/jobcard-cost-calculators/create')}}" class="btn btn-success">
                    {{ __('Cost Assesment') }}
                </a>
{{--                <button type="button" id="costassesment" class="btn btn-info customBtn" data-toggle="modal" data-box_per_sheet="5" data-gram="400" data-width="625" data-quantity="50000"  data-lenght="440" >--}}

{{--                    {{ __('Cost Assesment') }}--}}
{{--                </button>--}}
            </div>

        </div>


    </div>

    <div id="cost_assesment" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"></h4>
                </div>
                <div class="modal-body">

                    <table class="table table-bordered">
                        <thead>
                        <tr >
                            <th scope="col" colspan="8"  style="background-color: #010148 !important; color: white !important;">Cost Calculation</th>

                        </tr>
                        </thead>
                        <tbody>
                        <tr class="" style="background-color: #f1f180 !important;">
                            <th scope="col">Process</th>
                            <th scope="col">Sheet Price per SQM</th>
                            <th scope="col" id="sheet_price_per_sqm"></th>
                            <th scope="col">Board Thickness</th>
                            <th scope="col" class="ol"><input type="number" class="ol" id="gram" style="width: 100px;height: 100px;  border-width: 0px;"></th>
                            <th scope="col"></th>
                            <th scope="col" colspan="2" data-tip=""> Sheet Price Calculator </th>

                        </tr>
                        <tr class="bl">
                            <td > </td>
                            <td > </td>
                            <td >L (mm)</td>
                            <td >W (mm)</td>
                            <td >SQM</td>
                            <td >Cost</td>
                            <td > </td>
                            <td > </td>
                        </tr>

                        <tr class="bl">
                            <td >1</td>
                            <td >sheet size</td>
                            <td class="ol"><input type="number" class="ol" id="length" style="width: 100px;  border-width: 0px; ;" value="440"></td>
                            <td class="ol"><input type="number" class="ol" id="width" style="width: 100px;  border-width: 0px;" value="625"></td>
                            <td ><span id="sqm" data-tip="((lenght / 1000) * (width / 1000))"></span></td>
                            <td id="cost" data-tip="(((sqm * pricesqm) * 5) / 100) + (sqm * pricesqm)"></td>
                            <td > </td>
                            <td ><span id="sheetcost" data-tip=" (39.38 * 39.38) * (gram / 15500)"></span></td>
                        </tr >
                        <tr class="bl">
                            <td >2</td>
                            <td >Printing cost</td>
                            <td colspan="2">colors</td>
                            <td colspan="col" class="ol"><input type="number" class="ol" id="colornum" style="width: 100px;  border-width: 0px;"></td>
                            <td id="sumcolor" data-tip="no of color * 4.5"></td>
                            <td >Rating per Kg</td>
                            <td class="ol"><input type="number" class="ol" id="rpk" style="width: 100px;  border-width: 0px;" value="0"></td>
                        </tr>

                        <tr class="bl">
                            <td >3</td>
                            <td >Uv Warnish</td>
                            <td colspan="2">Area Coverage %</td>
                            <td class="ol"><label style="width: 50px"><input type="checkbox" id="uv_varnish_chk" checked  style="  width: 40px;height: 40px;" value="1"></label></td>
                            <td id="uv_varnish" data-tip="sqm * 10"></td>
                            <td >Rating per SQM</td>
                            <td ><span id="rps"></span></td>
                        </tr>
                        <tr class="bl">
                            <td >4</td>
                            <td >Special Uv</td>
                            <td colspan="2">Area Coverage %</td>
                            <td class="ol"><label style="width: 50px"><input type="checkbox" id="special_uv_chk" checked  style="  width: 40px;height: 40px;" value="1"></label></td>
                            <td id="special_uv" data-tip="sqm * 15"></td>
                            <td >Film price SQM</td>
                            <td class="ol"><input type="number" class="ol" id="fps" style="width: 100px;  border-width: 0px;" value="0"></td>
                        </tr>

                        <tr class="bl">
                            <td >5</td>
                            <td >Emboss Cost</td>
                            <td colspan="2">500 for 1000 sheet</td>
                            <td class="ol"><label style="width: 50px"><input type="checkbox" id="emboss_cost_chk" checked  style="  width: 40px;height: 40px;" value="1"></label></td>
                            <td id="emboss_cost" data-tip="1 * 600 / 1000 + 1 * 200 / quantity"></td>
                            <td >Lamination Exp</td>
                            <td class="ol"><input type="number" class="ol" id="le" style="width: 100px;  border-width: 0px;" value="0"></td>
                        </tr>

                        <tr class="bl">
                            <td >6</td>
                            <td >Die Cost</td>
                            <td colspan="2">500 for 1000 sheet</td>
                            <td class="ol"><label style="width: 50px"><input type="checkbox" id="die_cost_chk" checked style="  width: 40px;height: 40px;" value="1"></label></td>
                            <td id="die_cost" data-tip="1 * 600 / 1000 + 1 * 200 / quantity"></td>
                            <td >Freight</td>
                            <td class="ol"> <input type="number" class="ol" id="freight" style="width: 100px;  border-width: 0px;" value="0"></td>
                        </tr>

                        <tr class="bl">
                            <td >7</td>
                            <td >Pasting</td>
                            <td id="pasting">0.20</td>
                            <td >Box Per Sheet</td>
                            <th scope="col" class="ol"><input type="number" class="ol" id="box_per_sheet" style="width: 100px;  border-width: 0px;"></th>
                            <td id="pasting_cost" data-tip="pasting * box_per_sheet">0</td>
                            <td id=""></td>
                            <td > </td>
                        </tr>

                        <tr>
                            <td colspan="5">Total cost Of Sheet</td>

                            <td id="total_cost_of_sheet">0</td>
                            <td >Price SQM</td>
                            <td id="pricesqm"></td>
                        </tr>

                        <tr class="" style="background-color: #010148 !important;">
                            <td colspan="8"></td>

                        </tr>
                        <tr style="background-color: #f1f180">
                            <td >Total No. Of Unit</td>
                            <td >Rate Per Sheet</td>
                            <td >Box's Per sheet</td>
                            <td >Total cost including waste + packing</td>
                            <td >Initial charges</td>
                            <td > </td>
                            <td > </td>
                            <td >Quote Price</td>
                        </tr>
                        <tr class="bl">
                            <td class="ol"> <input type="number" class="ol" id="num_of_unit" style="width: 100px;  border-width: 0px;" value="0"></td>
                            <td id="rate_per_sheet">0</td>
                            <td class="box_per_sheet">0</td>
                            <td id="total_waste_packing_cost">6.38</td>
                            <td id="initial_cost">10000</td>
                            <td class="ol"><input type="number" step="any" class="ol" id="profit_percent" style="width: 100px;  border-width: 0px;" value="20"> </td>
                            <td > </td>
                            <td id="quote_price">0</td>

                        </tr>

                        </tbody>
                    </table>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>

        </div>
    </div>

@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-1"></div>
            <div class="col-md-10">

                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                            .toolremark{
                                text-decoration: none !important;
                                color: #76838f;
                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>

                                    {{--<th>--}}
                                    {{--<input type="checkbox" class="select_all">--}}
                                    {{--</th>--}}


                                    <th>
                                        Date
                                    </th>
                                    <th>
                                        Job Name
                                    </th>
                                    <th>
                                       Board
                                    </th>


                                    <th>
                                        Quote Price
                                    </th>




                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
@foreach($cost as $data)
<tr>
    <td>
        {{$data->job_date}}
    </td>
    <td>
        {{$data->job_name}}
    </td>
    <td>
        {{@$data->board->name}}
    </td>



    <td>
        {{@$data->unit_price}}
    </td>
    <td class="no-sort no-click text-right" id="bread-actions">

        <div class="btn-toolbar">
            @if(Auth::user()->hasRole('admin'))
                <button dataid="{{$data->id}}" class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-trash"></i> <span>Delete</span>
                </button>
            @endif
            <div class="modal fade" id="myModal" role="dialog">
                <div class="modal-dialog">

                    <!-- Modal content-->
                    <div class="modal-content">
                        <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this ?</h4>
                        </div>
                        <div class="modal-footer">

                            <form action="{{url('admin/jobcard-cost-calculators/destroy')}}" method="post">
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
            <a href='{{url("admin/jobcard-cost-calculators/{$data->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                <i class="voyager-eye"></i> <span>View</span>
            </a>
{{--            @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('ceo'))--}}
{{--                <a href='{{url("admin/jobcard-cost-calculators/{$data->id}/edit")}}' class="btn btn-info pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                    <i class="voyager-eye"></i> <span>Edit</span>--}}
{{--                </a>--}}


{{--            @endif--}}
        </div>

    </td>

</tr>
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
        $(document).ready(function(){
            $('[data-toggle="tooltip"]').tooltip();
        });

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
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })

        $(document).on("click", ".openImageDialog", function () {
            var myImageId = $(this).data('id');
            $(".modal-body #myImage").attr("src", myImageId);
        });


    </script>

    <script>
        $(document).ready(function () {
            $('.approveCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#approveid').val(id);
                $('#myModalapp').modal('show');
            });
            $('#costassesment').click(function () {

                var gram = parseInt($(this).attr('data-gram'));
                var rpk = parseInt(350);
                var fps = parseInt(0);
                var color = parseInt(5);


                var quantity = parseInt($(this).attr('data-quantity'));
                var box_per_sheet = parseInt($(this).attr('data-box_per_sheet'));
                $('#gram').val(gram);
                $('#rpk').val(rpk);
                $('#fps').val(fps);
                $('#colornum').val(color);
                $('#box_per_sheet').val(box_per_sheet);
                $('.box_per_sheet').html(box_per_sheet);

                $('#num_of_unit').val(quantity);

                sqm();
                sheetcost();

                rps();
                pricesqm();
                cost();
                sumcolor();
                uv_varnish_cost();
                special_uv_cost();
                emboss_cost();
                die_cost();
                pasting_cost();
                total_cost_of_sheet();
                quote_price();
                $('#cost_assesment').modal('show');
            });


        })



        $('#lenght').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#width').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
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
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#rpk').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#fps').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#le').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#freight').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#colornum').on('keyup', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#uv_varnish_chk').on('click', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#special_uv_chk').on('click', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#emboss_cost_chk').on('click', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#die_cost_chk').on('click', function () {
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#box_per_sheet').on('keyup', function () {

            var box_per_sheet=$(this).val();
            $('.box_per_sheet').html(box_per_sheet);
            sqm();
            sheetcost();

            rps();
            pricesqm();
            cost();
            sumcolor();
            uv_varnish_cost();
            special_uv_cost();
            emboss_cost();
            die_cost();
            pasting_cost();
            total_cost_of_sheet();
            quote_price();
        });
        $('#num_of_unit').on('keyup', function () {
            emboss_cost();
            die_cost();
            total_cost_of_sheet();
            quote_price();
        });

        $('#profit_percent').on('keyup', function () {

            quote_price();
        });


        function pricesqm() {
            var rps = parseFloat($('#rps').html());
            var fps = parseFloat($('#fps').val());
            var le = parseFloat($('#le').val());
            var freight = parseFloat($('#freight').val());
            var total = freight + fps + le + rps;
            $('#pricesqm').html(total.toFixed(2));
            $('#sheet_price_per_sqm').html(total.toFixed(2));
        }

        function sqm() {
            var lenght = $('#length').val();
            var width = $('#width').val();

            var sum = ((lenght / 1000) * (width / 1000));

            $('#sqm').html(sum.toFixed(3));
        }

        function sheetcost() {
            var gram = $('#gram').val();
            var sum = (39.38 * 39.38) * (gram / 15500);

            $('#sheetcost').html(sum.toFixed(2));

        }

        function rps() {
            var rpkg = parseFloat($('#rpk').val());
            var sum = parseFloat($('#sheetcost').html());
            var rps = (sum / 100) * rpkg;
            $('#rps').html(rps.toFixed(2));
        }

        function cost() {
            var sqm = parseFloat($('#sqm').html());

            var pricesqm = parseFloat($('#pricesqm').html());
            var total2 = (((sqm * pricesqm) * 5) / 100) + (sqm * pricesqm);
            $('#cost').html(total2.toFixed(2));
        }

        function sumcolor() {
            var color = parseFloat($('#colornum').val());
            var sumcolor = color * 4.5;
            $('#sumcolor').html(sumcolor.toFixed(2));
        }

        function uv_varnish_cost() {
            if ($('#uv_varnish_chk').is(":checked")) {

                var sqm = parseFloat($('#sqm').html());
                var uv_varnish = sqm * 10;
                $('#uv_varnish').html(uv_varnish.toFixed(2));

            } else {
                var sqm = parseFloat($('#sqm').html());
                var uv_varnish = sqm * 0;
                $('#uv_varnish').html(uv_varnish.toFixed(2));

            }
        }

        function special_uv_cost() {
            if ($('#special_uv_chk').is(":checked")) {

                var sqm = parseFloat($('#sqm').html());
                var special_uv = sqm * 15;
                $('#special_uv').html(special_uv.toFixed(2));

            } else {
                var sqm = parseFloat($('#sqm').html());
                var special_uv = sqm * 0;
                $('#special_uv').html(special_uv.toFixed(2));

            }
        }

        function emboss_cost() {
            if ($('#emboss_cost_chk').is(":checked")) {
                var quantity = parseInt($("#num_of_unit").val());

                var emboss_cost = 1 * 800 / 1000 + 1 * 200 / quantity;
                $('#emboss_cost').html(emboss_cost.toFixed(2));

            } else {
                var quantity = parseInt($("#num_of_unit").val());

                var emboss_cost = 0 * 800 / 1000 + 0 * 200 / quantity;
                $('#emboss_cost').html(emboss_cost.toFixed(2));

            }
        }

        function die_cost() {
            if ($('#die_cost_chk').is(":checked")) {

                var quantity = parseInt($("#num_of_unit").val());

                var die_cost = 1 * 800 / 1000 + 1 * 200 / quantity;
                $('#die_cost').html(die_cost.toFixed(2));

            } else {
                var quantity = parseInt($("#num_of_unit").val());

                var die_cost = 0 * 800 / 1000 + 0 * 200 / quantity;
                $('#die_cost').html(die_cost.toFixed(2));

            }
        }

        function pasting_cost() {
            var pasting = ($("#pasting").html());
            var box_per_sheet = ($("#box_per_sheet").val());

            var die_cost = pasting * box_per_sheet;

            $('#pasting_cost').html(die_cost.toFixed(2));
        }

        function total_cost_of_sheet() {
            var cost = ($("#cost").html());
            var sumcolor = ($("#sumcolor").html());
            var uv_varnish = ($("#uv_varnish").html());
            var special_uv = ($("#special_uv").html());
            var emboss_cost = ($("#emboss_cost").html());
            var die_cost = ($("#die_cost").html());
            var pasting_cost = ($("#pasting_cost").html());

            var total_cost_of_sheet = parseFloat(cost) + parseFloat(sumcolor) + parseFloat(uv_varnish) + parseFloat(special_uv) + parseFloat(emboss_cost) + parseFloat(die_cost) + parseFloat(pasting_cost);

            $('#total_cost_of_sheet').html(total_cost_of_sheet.toFixed(2));
            $('#rate_per_sheet').html(total_cost_of_sheet.toFixed(2));
            var box_per_sheet = $('.box_per_sheet').html();

            var total_waste_packing_cost = total_cost_of_sheet / box_per_sheet / 100 * 105;

            $('#total_waste_packing_cost').html(total_waste_packing_cost.toFixed(2));


        }

        function quote_price() {
            var total_waste_packing_cost = $('#total_waste_packing_cost').html();
            var profit_percent = $('#profit_percent').val();
            var initial_cost = $('#initial_cost').html();
            var num_of_unit = $('#num_of_unit').val();

            console.log(total_waste_packing_cost , profit_percent ,initial_cost , num_of_unit)
            total_waste_packing_cost= parseFloat(total_waste_packing_cost);
            initial_cost= parseFloat(initial_cost);
            var quote_price = (total_waste_packing_cost * (profit_percent / 100) + total_waste_packing_cost + (initial_cost / num_of_unit));

            $('#quote_price').html(quote_price.toFixed(2));
        }


    </script>
@stop
