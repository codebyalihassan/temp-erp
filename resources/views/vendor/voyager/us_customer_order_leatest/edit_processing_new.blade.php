
<style>
    label {
        font-size: 17px;
    }

</style>

@php
    $subcategory = \App\Models\UsCustomerOrderImg::find($order_detail->image);
if ($subcategory->options->count() > 0) {
    $all_finishes = $subcategory->options->pluck('id')->toArray();
} else {
    $all_finishes = \App\FinishingOption::where('file_type', $subcategory->type)->pluck('id')->toArray();
}
$finishes = \App\FinishingOption::where("pricing",0)->wherein('id', $all_finishes)->get()->groupBy('finishing_attribute');
$all = [];
foreach ($finishes as $attribute) {
    $all[$attribute[0]->attribute->name] = $attribute;
}
$type=$subcategory->type;
$finishes = $all;
$material = \App\Models\UsOrderMaterial::where('active', 1)->where('type', $subcategory->type)->orderBy('product_name')->get();
$optionsSelectType = $subcategory->options_select_type;
@endphp

@php
    $material4=$material;
    $material10=$material;
@endphp
@if($type==4)
    @include('vendor.voyager.us_customer_order_leatest.finishes.rigid_finishing_detail')
@elseif($type==6)
    @include('vendor.voyager.us_customer_order_leatest.finishes.banner_finishing_detail')
@elseif($type==7)
    @include('vendor.voyager.us_customer_order_leatest.finishes.cards_finishing_detail')
@elseif($type==8)
    @include('vendor.voyager.us_customer_order_leatest.finishes.brochure_finishing_detail')
@elseif($type==9)
    @include('vendor.voyager.us_customer_order_leatest.finishes.outerwear_finishing_detail')
@elseif($type==10)
    @include('vendor.voyager.us_customer_order_leatest.finishes.other_finishing_detail')
@else
    <div class="MuiBox-root css-1opm0co"
         style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
            <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                Product Material & Finishing Details</h5></div>
    </div>

    <div class="col-md-12">
        <div class="row">


            @php
                $first=json_decode($order_detail->first);
                $glass=json_decode($order_detail->glass);
                $extra_finishes=json_decode($order_detail->extra_finishes);
                $cut=json_decode($order_detail->cut);
                $bossing=json_decode($order_detail->bossing);
                $pasting=json_decode($order_detail->pasting);
        $all = [];

        if ($first !== null) {
            $all = array_merge($all, $first);
        }
        if ($glass !== null) {
            $all = array_merge($all, $glass);
        }

        if ($extra_finishes !== null) {
            $all = array_merge($all, $extra_finishes);
        }

        if ($cut !== null) {
            $all = array_merge($all, $cut);
        }

        if ($bossing !== null) {
            $all = array_merge($all, $bossing);
        }

        if ($pasting !== null) {
            $all = array_merge($all, $pasting);
        }
$input_show=array();
        foreach ($all as $key33=>$dt){
            $parts = explode(" | ", $dt);
            $all[$key33]=$parts[0];
            $input_show[$parts[0]]=@$parts[1];
        }

//        dd($all);


            @endphp

            @if($material->count())
                <div class="col-md-12 col-xs-12 col-sm-12">
                    <div class="form-group" style="display: flex">
                        <div>
                            <h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                Materials:</h4>
                        </div>
                        <select class="form-control select2" id="materialDropdown" required name="board_id[]"
                                style="margin-left: 10px">
                            <option value="">Select Option</option>
                            @foreach($material as $rec)
                                <option value="{{$rec->id}}"
                                        @if(@$order_detail->board_id==$rec->id) selected @endif>{{$rec->product_name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
            @if($type==1)
                <div class="col-md-6 col-xs-6 col-sm-6">

                    <div style="display: flex"><h4
                            style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                            Zipper:</h4>
                        <div class="row" style="padding: 10px 30px; ">
                            <div class="radio">
                                <label><input type="checkbox" class=" zipper" name="zipper[][]" value="Standard Zipper"
                                              @if(@$order_detail->zipper=='Standard Zipper') checked @endif>Standard
                                    Zipper</label>
                            </div>
                            <div class="radio" style="margin-top: -5px;">
                                <label><input type="checkbox" class=" zipper" name="zipper[][]" value="CR Zipper"
                                              @if(@$order_detail->zipper=='CR Zipper') checked @endif>CR Zipper</label>
                            </div>

                            <div class="radio">
                                <label><input type="checkbox" class=" zipper" name="zipper[][]"
                                              value="CR Zipper ( Grip & Pull)"
                                              @if(@$order_detail->zipper=='CR Zipper ( Grip & Pull)') checked @endif>CR
                                    Zipper ( Grip & Pull)</label>
                            </div>
                            <div class="radio">
                                <label><input type="checkbox" class=" zipper" name="zipper[][]"
                                              value="Powder Proof Zipper"
                                              @if(@$order_detail->zipper=='Powder Proof Zipper') checked @endif>Powder
                                    Proof Zipper</label>
                            </div>
                            <div class="radio">
                                <label><input type="checkbox" class=" zipper" name="zipper[][]"
                                              value="Easy Tear Open Zipper"
                                              @if(@$order_detail->zipper=='Easy Tear Open Zipper') checked @endif>Easy
                                    Tear Open Zipper</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xs-6 col-sm-6">

                    <div style="display: flex"><h4
                            style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                            Tear Notch:</h4>
                        <div class="row" style="display: flex;padding: 10px 30px; ">
                            <div class="radio" style="margin-top: -5px;">
                                <label><input type="checkbox" name="tearnotch[][]" class="tearnotch" value="Yes"
                                              @if(@$order_detail->tear_notch==1) checked @endif>Yes</label>
                            </div>
                            <div class="radio">
                                <label><input type="checkbox" name="tearnotch[][]" class="tearnotch" value="No"
                                              @if(@$order_detail->tear_notch!=1) checked @endif>No</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xs-6 col-sm-6">

                    <div style="display: flex"><h4
                            style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                            Hang Hole:</h4>
                        <div class="row" style="display: flex;padding: 10px 30px; ">
                            <div class="radio" style="margin-top: -5px;">
                                <label><input type="checkbox" name="hanghole[][]" class="hanghole" value="Yes"
                                              @if(@$order_detail->hanghole==1) checked @endif>Yes</label>
                            </div>
                            <div class="radio">
                                <label><input type="checkbox" name="hanghole[][]" class="hanghole" value="No"
                                              @if(@$order_detail->hanghole!=1) checked @endif>No</label>
                            </div>
                            <span class=" hang-holeextra @if(@$order_detail->hanghole!=1) hide @endif"
                                  style="display: flex">
                              <div class="radio">
                                <label><input type="checkbox" name="hanghole_type[][]" class="hanghole_type"
                                              value="Euro"
                                              @if(@$order_detail->hole=='Euro') checked @endif >Euro</label>
                              </div>

                              <div class="radio">
                                <label><input type="checkbox" name="hanghole_type[][]" class="hanghole_type"
                                              value="Round"
                                              @if(@$order_detail->hole=='Round') checked @endif  >Round</label>
                              </div>
                             </span>
                        </div>
                    </div>
                </div>

            @endif

            @if($type==3)

                <div class="row">
                    <div class="col-md-12"
                         style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                        @php
                            $label_types=App\LabelType::all();
                        @endphp
                        @foreach($label_types as $label_key=>$dt)
                            <div class="main_cat">
                                <img class="labelmaintype" onclick="toggleSelection(this)" data-id="{{$dt->id}}"
                                     style="width: 150px;height: 150px;border: 1px solid black;border-radius: 20px;"
                                     src="https://erp.print247.us/storage/{{$dt->image}}">
                                <p class="showtick  @if(@$order_detail) @if(@$order_detail->label_type==$dt->id) @else hidden @endif  @else @if($label_key==0) @else hidden @endif @endif  "
                                   style="font-size: 20px">✔</p>
                            </div>
                        @endforeach
                    </div>
                    <input type="hidden" @if(@$order_detail->label_type) value="{{@$order_detail->label_type}}"
                           @else value="1" @endif class="label_type" name="label_type[]">

                </div>
                <div class="row" style="margin-top: 30px">

                    <div class="col-md-12 col-xs-12 col-sm-12 ">
                        <div
                            class="form-group roll  @if(@$order_detail) @if(@$order_detail->label_type==1) @else hidden @endif @else  @endif"
                            style="display: flex">
                            <div><h4
                                    style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    Direction:</h4></div>
                            <div>
                                <div class="col-md-12"
                                     style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                                    <h2>Outside</h2>
                                    <div style="display: flex">
                                        @php
                                            $label_types=App\QueryDirection::all();
                                        @endphp
                                        @foreach($label_types as $label_key=>$dt)
                                            @if($label_key==4)
                                    </div>

                                </div>
                                <div class="col-md-12"
                                     style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                                    <h2>Inside</h2>
                                    <div style="display: flex">

                                        @endif
                                        <div class="main_cat">
                                            <img class="labeldirectionimg" onclick="toggleSelection(this)"
                                                 data-name="{{$dt->value}}"
                                                 style="width: 130px;height: 130px;border: 1px solid black;border-radius: 20px;"
                                                 src="https://erp.print247.us/storage/{{$dt->img}}">
                                            <p class="showticklabel  @if(@$order_detail) @if($order_detail->direction==$dt->value) @else hidden @endif  @else @if($label_key==2) @else hidden @endif @endif"
                                               style="font-size: 20px">✔</p>
                                        </div>

                                        @endforeach
                                        <input type="hidden"
                                               @if(@$order_detail->direction) value="{{@$order_detail->direction}}"
                                               @else value="3" @endif  name="direction[][]" class="direction">
                                    </div>
                                </div>
                            </div>
                            {{--                <select class="form-control direction" id="" style="margin-left: 10px" name="direction[][]" required>--}}
                            {{--                    <option value="">Select Option</option>--}}
                            {{--                    <option value="Top First" @if(@$order_detail->direction=='Top First') selected @endif>Top First</option>--}}
                            {{--                    <option value="Bottom First" @if(@$order_detail->direction=='Bottom First') selected @endif>Bottom First</option>--}}
                            {{--                    <option value="Right Side First" @if(@$order_detail->direction=='Right Side First') selected @endif>Right Side First</option>--}}
                            {{--                    <option value="Left Side First" @if(@$order_detail->direction=='Left Side First') selected @endif>Left Side First</option>--}}
                            {{--                    <option value="No Prefrerence/Hand applied" @if(@$order_detail->direction=='No Prefrerence/Hand applied') selected @endif>No Prefrerence/Hand applied</option>--}}

                            {{--                </select>--}}
                        </div>
                        <div
                            class="form-group roll @if(@$order_detail) @if(@$order_detail->label_type==1) @else hidden @endif @else  @endif"
                            style="display: flex;margin-top: 20px">
                            <div><h4
                                    style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    Core Dia:</h4></div>
                            {{--                    <select class="form-control core_dia" id="" style="margin-left: 10px" name="core_dia[][]" required>--}}
                            <select class="form-control core_dia" id="" style="margin-left: 10px" name="core_dia[][]">
                                <option value="">Select Option</option>
                                <option value="1" @if(@$order_detail->core_dia=='1') selected @endif>1</option>
                                <option value="3" @if(@$order_detail->core_dia=='3') selected @endif>3</option>

                            </select>
                        </div>
                        <div
                            class="form-group roll @if(@$order_detail) @if(@$order_detail->label_type==1) @else hidden @endif @else  @endif"
                            style="display: flex;margin-top: 20px">
                            <div><h4
                                    style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    No of label per roll:</h4></div>
                            <input type="number" value="{{@$order_detail->no_of_label_per_roll}}"
                                   name="no_of_label_per_roll[]" class="no_of_label_per_roll form-control">
                        </div>


                    </div>
                    @endif


                    @foreach($finishes as $key=>$options)
                        <div class="col-md-6 col-xs-6 col-sm-6">
                            <div class="form-group">
                                <div style="display: flex">
                                    <h4 style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">{{$key}}
                                        :</h4>
                                    <div class="row" style="display: block; margin-left: 15px">
                                        @foreach($options as $single)
                                            @php($selectType = @$optionsSelectType[$single->id] ?? null)
                                            @php($inputAttributes = in_array($selectType,["selected","permanent_selected"]) ? "checked" : "")
                                            <div class="checkbox">
                                                <label>
                                                    <input
                                                        class="{{$single->attribute->class_name}} {{$selectType}}  {{$single->class_name}} @if($single->input==1) inputshow @endif"
                                                        type="checkbox" {{$inputAttributes}} @if(@in_array($single->name,@$all)) checked @endif
                                                        value="{{$single->name}}">{{$single->name}}
                                                </label>


                                                @if($single->class_name == "valve")
                                                    @php($valveOptionStyle = !empty($inputAttributes) || in_array($single->name,@$all) ? "flex" : "none")
                                                    <div class="valve-option" style="display:{{$valveOptionStyle}};">
                                                        @foreach(["valve-1"=>["front","back"],"valve-2"=>["one_way","two_way"]] as $valveKey => $valves)
                                                            @foreach($valves as $valve)
                                                                <label>
                                                                    <input value="{{$valve}}"
                                                                        class="extra_finishes valve-checkbox {{$valveKey}}"
                                                                        data-id="{{str_replace("valve-"," ",$valveKey)}}"
                                                                           @if(in_array($valve,$all)) checked @endif
                                                                        type="checkbox">{{ucwords(str_replace("_"," ",$valve)) }}
                                                                </label>
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                @endif





                                                @if($single->input==1 && @$input_show[$single->name])
                                                    <input class="form-control input_new "
                                                           value="{{@$input_show[$single->name]}}">
                                                @elseif($single->input==1)
                                                    <input class="form-control input_new hide"
                                                           value="">
                                                @endif

                                                @if($single->id==4 || $single->id==24 || $single->id==57)
                                                    <input
                                                        class="form-control  form-control-sm box-panton_color color @if(!@in_array("Panton color",$all)) hide @endif"
                                                        value="{{@$order_detail->color}}" name="color[][]">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                </div>
                            </div>
                        </div>
                    @endforeach
                    @if($type==1)
                        <div class="col-md-6 col-xs-6 col-sm-6">
                            <div style="display: flex"><h4
                                    style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    Thickness:</h4>
                                <div class="row" style="display: flex;padding: 10px 30px; ">
                                    <label for="">Micron:</label>
                                    <select class="micron_dropdown micro" name="micro[][]" id="" required
                                            style="font-size: 17px">
                                        <option>Select Option</option>
                                        <option value="80" @if(@$order_detail->thickness_micro==80) selected @endif >
                                            80
                                        </option>
                                        <option value="90" @if(@$order_detail->thickness_micro==90) selected @endif>90
                                        </option>
                                        <option value="100" @if(@$order_detail->thickness_micro==100) selected @endif>
                                            100
                                        </option>
                                        <option value="110" @if(@$order_detail->thickness_micro==110) selected @endif>
                                            110
                                        </option>
                                        <option value="120" @if(@$order_detail->thickness_micro==120) selected @endif>
                                            120
                                        </option>
                                        <option value="130" @if(@$order_detail->thickness_micro==130) selected @endif>
                                            130
                                        </option>
                                        <option value="140" @if(@$order_detail->thickness_micro==140) selected @endif>
                                            140
                                        </option>
                                        <option value="150" @if(@$order_detail->thickness_micro==150) selected @endif>
                                            150
                                        </option>
                                    </select>


                                    <label for="">Mil:</label>
                                    <input type="text" class="mil" name="mil[][]"
                                           value="{{@$order_detail->thickness_mil}}" readonly
                                           style="font-size: 17px;width: 40%">

                                </div>
                            </div>
                        </div>
                    @endif

                </div>


        </div>
    </div>
    <div class="MuiBox-root css-1opm0co"
         style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
            <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                Any Special Requirement</h5></div>
    </div>
    <div class="col-md-12 col-xs-12 col-sm-12">
    <textarea class="form-control" name="special_requirement[]" rows="3">{{@$order_detail->special_requirement}}
    </textarea>
    </div>


@endif

