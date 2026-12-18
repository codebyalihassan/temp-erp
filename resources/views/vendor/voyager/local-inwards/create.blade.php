@extends('voyager::master')
@php  $generalorder=App\LocalInward::first(); @endphp
@can('add',$generalorder)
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
        }input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
             -webkit-appearance: none;
             margin: 0;
         }

        input[type="number"] {
            -moz-appearance: textfield;
        }
    </style>
@stop



@section('page_header')

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title" style="margin-left: 20%;">
                    <i class=""></i>
                   Local Inward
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
                    <form action="{{url('admin/local-inwards')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">
                            {{--<div class="alert alert-danger">--}}
                            {{--<ul>--}}
                            {{--<li></li>--}}
                            {{--</ul>--}}
                            {{--</div>--}}

                            <div class="col-md-12">


                                    <div class="col-md-4" >

                                        @if(Auth::user()->hasRole('admin') )

                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Select Local Inward Factory<span class="color" style="color: red;">*</span></label>
                                        <select class="form-control select2" required name="factory_id" id="gate_branch">
                                            <option value="">Select One</option>
                                            @foreach($factory as $fact)
                                            <option  value="{{$fact->id}}">{{ucfirst($fact->name)}}</option>
                                              @endforeach
                                        </select>
                                    </div>

{{--                                            @elseif()--}}
                                            @endif
                                    </div>

                                <div class="col-md-4" >
                                <div class="form-group" >
                                    <h1 class="font-weight-bold" style="text-align: center" for="name">Local Inward</h1>

                                </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">LI Number<span class="color">*</span></label>
                                    <input type="text" readonly required value="{{$do}}" class="form-control" name="donumber" placeholder="Enter Item Name">
                                </div>
                            </div>








                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Created By<span class="color"></span></label>
                                    <input type="text" readonly  class="form-control" name="created_by" value="{{$user->name." | ". ucfirst($user->role->name)}}" placeholder="Enter Item Name">

                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Select Department<span class="color" style="color: red;">*</span></label>
                                    <select class="form-control select2" required name="department_id[]" multiple >
                                    <option value="">Select One</option>
                                    @foreach($department as $name)
                                        <option  value="{{$name->id}}">{{ucfirst($name->display_name)}}</option>
                                        @endforeach
                                        </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">From ,<span class="color"></span></label>
{{--                                    <textarea type="text"  class="form-control" name="to" value="" ></textarea>--}}
                                    <input type="text"  class="form-control" name="to" value="" >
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


                                    <th style="width: 130px; ">Quantity</th>
                                    <th style="width: 250px; ">Unit</th>
                                    {{--<th style="width: 150px;">UOM</th>--}}
                                    <th>Action</th>

                                </tr>
                                </thead>
                                <tbody id="acc_table">
                                <tr>
                                    {{--<td><input type="text" name="ponumber" placeholder="" required class="form-control"></td>--}}
                                    {{--<td><input type="text" id="item_id" name="id[]" placeholder="" required class="form-control"></td>--}}
                                    {{--<td>--}}
                                        {{--<input type="text" name="items[]" placeholder="" required class="form-control">--}}
                                        {{--<select class="form-control select2" required name="items[]" id="target1">--}}
                                            {{--<option value="">Select One</option>--}}
                                            {{--@foreach($items as $item)--}}
                                            {{--<option value="{{$item->id}}">{{$item->product_name }}--}}
                                            {{--</option>--}}
                                            {{--@endforeach--}}
                                        {{--</select>--}}
                                    {{--</td>--}}
                                    <td>
                                        <input type="textarea" id="item_name" name="item_name[]" placeholder="" required class="form-control">
                                    </td>
                                    <td><input type="text" id="item_detail[]" name="item_detail[]" value=" " placeholder="" style="resize: none"  class="form-control"></td>
                                    <td><input type="number" id="cart_qty[]" step="any" name="cart_qty[]" placeholder="" style="resize: none" required class="form-control"></td>
                                    <td class="radio_button">
                                        <input type="radio" class="radio_input" id="radio[]" name="unit/0[]" value="pcs" placeholder="" style="resize: none" required  ><span>PCS</span>
                                        <input type="radio"  class="radio_input" id="radio[]" name="unit/0[]" value="ctn" placeholder="" style="resize: none" required ><span>CTN</span>
                                        <input type="radio"  class="radio_input" id="radio[]" name="unit/0[]" value="box" placeholder="" style="resize: none" required ><span>Box's</span>
                                        <input type="radio"  class="radio_input" id="radio[]" name="unit/0[]" value="kg" placeholder="" style="resize: none" required ><span>Kg's</span>
                                    </td>
{{--                                    <td><button style="margin-top: 0px" class="btnDelete btn btn-danger" > <i class="voyager-trash"></i>  </button></td>--}}
                                    {{--                                    <td><input type="number" name="cart_qty[]" placeholder="" class="form-control"></td>--}}
                                    <td>  <div id="btn2"  class="btn btn-success">+ Add Line</div></td>
                                </tr>
                                </tbody>
                            </table>
                        </div><!-- panel-body -->
                        <div class="col-md-12">
                            <hr>
                        </div>

                        <div class="col-md-12">
                            <div class="form-group" >
                                <label class="font-weight-bold" for="name">Receiver Name,<span class="color"></span></label>
                                {{--                                    <textarea type="text"  class="form-control" name="to" value="" ></textarea>--}}
                                <input type="text"  class="form-control" name="driver_name" value="" >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" >
                                <label class="font-weight-bold" for="name">Driver Name,<span class="color"></span></label>
                                {{--                                    <textarea type="text"  class="form-control" name="to" value="" ></textarea>--}}
                                <input type="text"  class="form-control" name="driver" value="" >
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group" >
                                <label class="font-weight-bold" for="name">Vehicle Mo,<span class="color"></span></label>
                                {{--                                    <textarea type="text"  class="form-control" name="to" value="" ></textarea>--}}
                                <input type="text"  class="form-control" name="driver_vehicle_no" value="" >
                            </div>
                        </div>
                        <div class="col-md-12">
                            <hr>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold" for="name">Remarks<span class="color">*</span></label>
                                <textarea type="textarea"  class="form-control" name="remarks" placeholder=""></textarea>
                            </div>
                        </div>
                        <div class="panel-footer">
                            <button id="submit" type="submit" style="margin-left: 44%;" class="btn btn-primary save">{{ ('Submit') }}</button>
                        </div>





                    </form>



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
                document.addEventListener("mousewheel", function(event){
                    if(document.activeElement.type === "number"){
                        document.activeElement.blur();
                    }
                });







                $(".radio_button").each(function(i) {
                    $(this).find('.radio_input').attr('name', $(this).find('.radio_input').attr('name') + i);
                });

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


            $("#btn2").click(function(){




                var rowCount = $('#myTable tr').length;

                $("#acc_table").append("           <tr>\n" +
                    "\n" +
                    "                                    {{--<td><input type=\"text\" name=\"ponumber\" placeholder=\"\" required class=\"form-control\"></td>--}}\n" +
                    "\n" +
                    "\n" +
                    "                                    {{--<td><input type=\"text\" id=\"item_id\" name=\"id[]\" placeholder=\"\" required class=\"form-control\"></td>--}}\n" +
                    "\n" +
                    "\n" +
                    "\n" +
                    "                                    {{--<td>--}}\n" +
                    "                                        {{--<input type=\"text\" name=\"items[]\" placeholder=\"\" required class=\"form-control\">--}}\n" +
                    "                                        {{--<select class=\"form-control select2\" required name=\"items[]\" id=\"target1\">--}}\n" +
                    "                                            {{--<option value=\"\">Select One</option>--}}\n" +
                    "                                            {{--@foreach($items as $item)--}}\n" +
                    "                                            {{--<option value=\"{{$item->id}}\">{{$item->product_name }}--}}\n" +
                    "                                            {{--</option>--}}\n" +
                    "                                            {{--@endforeach--}}\n" +
                    "                                        {{--</select>--}}\n" +
                    "                                    {{--</td>--}}\n" +
                    "\n" +
                    "\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"textarea\" id=\"item_name\" name=\"item_name[]\" placeholder=\"\" required class=\"form-control\">\n" +
                    "\n" +
                    "\n" +
                    "                                    </td>\n" +
                    "                                    <td><input type=\"text\" id=\"item_detail[]\" name=\"item_detail[]\" placeholder=\"\" style=\"resize: none\"  class=\"form-control\"></td>\n" +
                    "                                    <td><input type=\"number\" id=\"cart_qty[]\" step=\"any\" name=\"cart_qty[]\" placeholder=\"\" style=\"resize: none\" required class=\"form-control\"></td>\n" +
                    "                                    <td>\n" +
                    "                                        <input type=\"radio\" id=\"radio[]\" name=\"unit/" + (rowCount-1) + "[]\" value=\"pcs\" placeholder=\"\" style=\"resize: none\" required  ><span>PCS</span>\n" +
                    "                                        <input type=\"radio\" id=\"radio[]\" name=\"unit/" + (rowCount-1) + "[]\" value=\"ctn\" placeholder=\"\" style=\"resize: none\" required ><span>CTN</span>\n" +
                    "                                        <input type=\"radio\" id=\"radio[]\" name=\"unit/" + (rowCount-1) + "[]\" value=\"kg\" placeholder=\"\" style=\"resize: none\" required ><span>Kg's</span>\n" +
                    "                                    </td>\n" +
                    "                                    \n" +
                    "                                    <td><button style=\"margin-top: 0px\" class=\"btnDelete btn btn-danger\" > <i class=\"voyager-trash\"></i>  </button></td>\n" +
                    "\n" +
                    "\n" +
                    "                                    {{--                                    <td><input type=\"number\" name=\"cart_qty[]\" placeholder=\"\" class=\"form-control\"></td>--}}\n" +
                    "{{--                                    <td>  <div id=\"btn2\"  class=\"btn btn-success\">+ Add Line</div></td>--}}\n" +
                    "\n" +
                    "                                </tr>");
            });
        });
    </script>

    <script>
        $("#myTable").on('click', '.btnDelete', function () {
            $(this).closest('tr').remove();
        });
    </script>



@stop
