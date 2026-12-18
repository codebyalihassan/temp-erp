@extends('voyager::master')
@php  $generalorder=App\Models\GeneralGatePass::first(); @endphp
@can('read',$generalorder)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>

        .form-control{
            border: 1px solid #6a6767 !important;
        }
        .panel-body .select2-selection {
            border: 1px solid #6a6767;
        }
        hr {
            margin-bottom: 20px;
            border-top: 1px solid #6a6767;
        }
        .color{
            color: red;
        }
    </style>
@stop



@section('page_header')

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title" style="margin-left: 20%;">
                    <i class=""></i>
                    Local gate Pass
                </p>


            </div>
            <div class="col-md-6" style="margin-bottom: 0px">


                @if ($message = Session::get('info'))
                    @foreach($message as $ids)
                        <div class="alert alert-danger alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $ids->product_name }} is UnSufficient for this transaction </strong>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>






        @stop

        @section('content')
            <div class="page-content edit-add container-fluid">
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">

                        <div class="panel panel-bordered">
                            <!-- form start -->

                                <!-- PUT Method if we are editing -->
                                <!-- CSRF TOKEN -->

                                <div class="panel-body">
                                    {{--<div class="alert alert-danger">--}}
                                    {{--<ul>--}}
                                    {{--<li></li>--}}
                                    {{--</ul>--}}
                                    {{--</div>--}}

                                    <div class="col-md-12">



                                        <div class="col-md-12" >
                                            <div class="form-group" >
                                                <h1 class="font-weight-bold" style="text-align: center" for="name">Gate Pass</h1>

                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">GP Number<span class="color">*</span></label>
                                            <input type="text" readonly required value="{{$do}}" class="form-control" name="donumber" placeholder="Enter Item Name">
                                        </div>
                                    </div>






                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Created By<span class="color"></span></label>
                                            <input type="text" readonly  class="form-control" name="created_by" value="{{$general_gate_pass->user->name." | ". ucfirst($general_gate_pass->user->role->name)}}" placeholder="Enter Item Name">

                                        </div>
                                    </div>


                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">To ,<span class="color"></span></label>
                                            {{--                                    <textarea type="text"  class="form-control" name="to" value="" ></textarea>--}}
                                            <input type="text"  class="form-control" value="{{$general_gate_pass->to_name}}" name="to" value="" >
                                        </div>
                                    </div>


                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Date<span class="color"></span></label>
                                            <input type=""  readonly class="form-control" name="date" value="{{date('d-m-Y')}}" placeholder="Enter Item Name">
                                        </div>
                                    </div>





                                    {{-- <h2>Accommodation</h2> --}}
                                    <table class="table table-hover" id="myTable">
                                        <thead>
                                        <tr>

                                            {{--<th style="width: 70px;">ID</th>--}}

                                            <th style="width: 400px;">Item Name</th>
                                            <th style="width: 400px;">Item Detail</th>

                                            {{--<th style="width: 200px;">Category</th>--}}


                                            <th style="width: 130px; ">Carton Qty</th>
                                            <th style="width: 250px; ">unit</th>
                                            {{--<th style="width: 150px;">UOM</th>--}}
                                            {{--                                            <th>Action</th>--}}

                                        </tr>
                                        </thead>
                                        <tbody id="acc_table">

                                        @foreach($general_gate_pass->detail as $key => $detail)
                                            <tr>



                                                <td>
                                                    <input type="textarea" id="item_name" value="{{$detail->item_name}}"  name="item_name[]" placeholder="" required class="form-control">
                                                    <input type="hidden" id="item_name" value="{{$detail->id}}"  name="item_id[]" placeholder="" required class="form-control">


                                                </td>
                                                <td><textarea type="textarea" id="item_detail[]" value="{{$detail->item_detail}}" name="item_detail[]" placeholder="" style="resize: none" required class="form-control"> {{$detail->item_detail}}</textarea></td>
                                                <td><input type="number" name="cart_qty[]"  value="{{$detail->cart_qty}}" placeholder="" class="form-control"></td>
                                                <td class="radio_button">
                                                    <input type="radio" class="radio_input" id="radio[]" @if($detail->unit == "pcs") checked @endif   name="unit/{{$key}}[]" value="pcs" placeholder="" style="resize: none" required  ><span>PCS</span>
                                                    <input type="radio"  class="radio_input" id="radio[]" @if($detail->unit == "ctn") checked @endif     name="unit/{{$key}}[]" value="ctn" placeholder="" style="resize: none" required ><span>CTN</span>
                                                    <input type="radio"  class="radio_input" id="radio[]" @if($detail->unit == "kg") checked @endif   name="unit/{{$key}}[]" value="kg" placeholder="" style="resize: none" required ><span>Kg's</span>
                                                </td>

                                                {{--                                            @if($key ==0)--}}
                                                {{--                                            <td>  <div id="btn2"  class="btn btn-success">+ Add Line</div></td>--}}
                                                {{--                                            @else--}}
                                                {{--                                            <td><button style="margin-top: 0px" class="btnDelete btn btn-danger" > <i class="voyager-trash"></i>  </button></td>--}}
                                                {{--                                        @endif--}}
                                            </tr>
                                        @endforeach

                                        </tbody>
                                    </table>
                                </div><!-- panel-body -->

                                <div class="col-md-12">
                                    <hr>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Driver Name,<span class="color"></span></label>
                                        {{--                                    <textarea type="text"  class="form-control" name="to" value="" ></textarea>--}}
                                        <input type="text" required  class="form-control" name="driver_name" value="{{$general_gate_pass->driver_name}}" >
                                    </div>
                                </div>


                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Mobile Number<span class="color"></span></label>
                                        <input type="text" required  class="form-control" name="mobile" value="{{$general_gate_pass->mobile}}" >
                                    </div>
                                </div

                                <div class="col-md-12">
                                    <hr>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Remarks<span class="color">*</span></label>
                                        <textarea type="textarea" required value="{{$general_gate_pass->remarks}}" class="form-control" name="remarks" placeholder=""> {{$general_gate_pass->remarks}}</textarea>
                                    </div>
                                </div>


                                <div class="panel-footer">
                                    <button id="submit" type="submit" style="margin-left: 44%;" class="btn btn-primary save">{{ ('Submit') }}</button>
                                </div>









                        </div>
                    </div>
                </div>
            </div>
            <?php

            $simple = 'demo text string';

            $complexArray = array('demo', 'text', array('foo', 'bar'));

            ?>

        <!-- End Delete File Modal -->
            <script href="http://ajax.googleapis.com/ajax/libs/jquery/1.4.3/jquery.min.js"></script>
        @stop
        @else
            @include('vendor.voyager.errors.authenticate_error')

        @endcan
        @section('javascript')



            <script>


                function check()
                {       var selects = document.querySelectorAll('select'),
                    notify = document.getElementById('notification');
                    function getOthers(current){
                        var values = [];
                        for(var i=0;i<selects.length;i++){
                            if(selects[i].value!='null' && selects[i]!=current)
                                values.push(selects[i].value);
                        }
                        return values;
                    }
                    function checkUnique(){
                        if(this.value && getOthers(this).indexOf(this.value)>-1){
                            notify.innerText = 'You already selected that';
                            this.value = null;
                        }
                    }
                    for(var i=0;i<selects.length;i++)
                        selects[i].onchange = checkUnique;
                    document.getElementById('submit').onclick = function(){
                        var values = getOthers();
                        console.log(values);
                        if(values.length < 6){
                            notify.innerText = 'select all six';
                            return false;
                        }
                        notify.innerText = '';
                        return true;
                    }

                }



            </script>

            <script>
                $(document).ready(function(){


                    $("input").prop("disabled", true);
                    $("textarea").prop("disabled", true);
                    $("select").prop("disabled", true);

                    $("#btn2").click(function(){



                        $("#acc_table").append("<tr>\n" +
                            // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                                {{--"                            <td> <select class=\" select2 form-control  \" name=\"items[]\" >\n" +--}}
                                        {{--"                                             <option value=\"\">Select One</option>\n" +--}}
                                        {{--"                                           @foreach($items as $item)\n" +--}}
                                        {{--"                                            <option value=\"{{$item->id}}\">  \n" +--}}
                                        {{--"                                                @if($item->category_item == 'inks')\n" +--}}
                                        {{--"                                                    {{'INKS'}}\n" +--}}
                                        {{--"                                                @elseif($item->category_item == 'varnish')\n" +--}}
                                        {{--"                                                    {{'VARNISHE/COATING'}}\n" +--}}
                                        {{--"                                                @elseif($item->category_item == 'consume')\n" +--}}
                                        {{--"                                                    {{'CONSUMABLE'}}\n" +--}}
                                        {{--"                                                @endif\n" +--}}
                                        {{--"                                                {{$item->product_name}}\n" +--}}
                                        {{--"                                            </option>\n" +--}}
                                        {{--"                                            @endforeach\n" +--}}
                                        {{--"                                        </select></td>\n" +--}}
                                    "                            <td><input type=\"textarea\" name=\"item_name[]\"  required class=\"form-control\"></td>\n" +
                            "                            <td><textarea type=\"textarea\" name=\"item_detail[]\" style=\"resize:none\"  required class=\"form-control\"></textarea></td>\n" +
                            "                            <td><input type=\"number\" name=\"cart_qty[]\"  class=\"form-control\"></td>\n" +
                            "                            <td><input type=\"number\" name=\"total_qty[]\"  required class=\"form-control\"></td>\n" +

                            "\n" +
                            "                     <td><button style=\"margin-top: 0px\" class=\"btnDelete btn btn-danger\" > <i class=\"voyager-trash\"></i>  </button></td>    </tr>");
                    });
                });
            </script>

            <script>


                $("#myTable").on('click', '.btnDelete', function () {
                    $(this).closest('tr').remove();
                });
            </script>



@stop
