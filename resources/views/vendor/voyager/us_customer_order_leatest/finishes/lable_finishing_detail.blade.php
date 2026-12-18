<style>
    label{
    font-size: 17px;
    }
  .showticklabel{
      color: green !important;
      font-size: 25px !important;
  }
    .showtick{
      color: green !important;
        font-size: 25px !important;

    }
.main_cat {
    position: relative;
    padding: 13px;
}
    .main_cat p{
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%,-50%);
    }
</style>

<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Product Material & Finishing Details</h5></div>
</div>
<div>
    <div class="col-md-12">
        <div class="row">
                 <div class="col-md-12" style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                     @php
                         $label_types=App\LabelType::all();
                     @endphp
                     @foreach($label_types as $label_key=>$dt)
                         <div class="main_cat">
                         <img class="labelmaintype" onclick="toggleSelection(this)" data-id="{{$dt->id}}" style="width: 150px;height: 150px;border: 1px solid black;border-radius: 20px;" src="https://erp.print247.us/storage/{{$dt->image}}">
                        <p class="showtick  @if(@$order_detail) @if(@$order_detail->label_type==$dt->id) @else hidden @endif  @else @if($label_key==0) @else hidden @endif @endif  " style="font-size: 20px">✔</p>
                         </div>
                             @endforeach
                 </div>
            <input type="hidden" @if(@$order_detail->label_type) value="{{@$order_detail->label_type}}" @else value="1" @endif class="label_type" name="label_type[]">

        </div>
        <div class="row" style="margin-top: 30px">

            <div class="col-md-12 col-xs-12 col-sm-12 " >
                <div class="form-group roll  @if(@$order_detail) @if(@$order_detail->label_type==1) @else hidden @endif @else  @endif" style="display: flex">
                    <div><h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Direction:</h4></div>
                       <div>
                    <div class="col-md-12" style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                        <h2>Outside</h2>
                        <div style="display: flex">
                        @php
                            $label_types=App\QueryDirection::all();
                        @endphp
                        @foreach($label_types as $label_key=>$dt)
                            @if($label_key==4)
                        </div>

                    </div>
                    <div class="col-md-12" style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                        <h2>Inside</h2>
                        <div style="display: flex">

                    @endif
                            <div class="main_cat">
                                <img class="labeldirectionimg" onclick="toggleSelection(this)" data-name="{{$dt->value}}" style="width: 130px;height: 130px;border: 1px solid black;border-radius: 20px;" src="https://erp.print247.us/storage/{{$dt->img}}">
                                <p class="showticklabel  @if(@$order_detail) @if($order_detail->direction==$dt->value) @else hidden @endif  @else @if($label_key==2) @else hidden @endif @endif" style="font-size: 20px">✔</p>
                            </div>

                        @endforeach
                        <input type="hidden" @if(@$order_detail->direction) value="{{@$order_detail->direction}}" @else value="3" @endif  name="direction[][]" class="direction">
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
                <div class="form-group roll @if(@$order_detail) @if(@$order_detail->label_type==1) @else hidden @endif @else  @endif" style="display: flex;margin-top: 20px">
                    <div><h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Core Dia:</h4></div>
{{--                    <select class="form-control core_dia" id="" style="margin-left: 10px" name="core_dia[][]" required>--}}
                    <select class="form-control core_dia" id="" style="margin-left: 10px" name="core_dia[][]" >
                        <option value="">Select Option</option>
                        <option value="1" @if(@$order_detail->core_dia=='1') selected @endif>1</option>
                        <option value="3" @if(@$order_detail->core_dia=='3') selected @endif>3</option>

                    </select>
                </div>
                <div class="form-group roll @if(@$order_detail) @if(@$order_detail->label_type==1) @else hidden @endif @else  @endif" style="display: flex;margin-top: 20px">
                    <div><h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">No of label per roll:</h4></div>
                    <input type="number" value="{{@$order_detail->no_of_label_per_roll}}" name="no_of_label_per_roll[]" class="no_of_label_per_roll form-control">
                </div>


            </div>


        <div class="col-md-6 col-xs-6 col-sm-12 " >
                <div class="form-group" style="display: flex">
                    <div><h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Material:</h4></div>
                    <select class="form-control board_id" id="materialDropdown" style="margin-left: 10px" name="board_id[]" >
                        <option value="">Select Option</option>
                        @foreach($material3 as $rec)
                            <option value="{{$rec->id}}" @if(@$order_detail->board_id==$rec->id) selected @endif>{{$rec->product_name}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="display: flex">
                    <div style="display: flex"><h4 style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;"> Finishes:</h4>
                    <div class="row" style="display: block; ">
                        <div class="checkbox" >
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination  gloss"
                                          type="checkbox" id="gloss_uv" name="glass[][]" value="Gloss UV"  @if(@in_array('Gloss UV',@json_decode(@$order_detail->glass))) checked @endif> Gloss UV</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination gloss"
                                          type="checkbox" id="gloss_laminated"  name="glass[][]" value="Gloss Laminated" @if(@in_array('Gloss Laminated',@json_decode(@$order_detail->glass))) checked @endif > Gloss
                                Laminated</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination gloss"
                                          type="checkbox" id="dripp_off" name="glass[][]" value="Drip Off" @if(@in_array('Drip Off', @json_decode(@$order_detail->glass), true) || @in_array('Drip off', @json_decode(@$order_detail->glass), true)) checked @endif > Dripp Off</label>
                        </div>
                        <div class="checkbox" >
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination gloss"
                                          type="checkbox" name="glass[][]"  id="Softouch Lamination"
                                          value="Softouch Lamination" @if(@in_array('Softouch Lamination',@json_decode(@$order_detail->glass))) checked @endif> Softouch Lamination</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination gloss"
                                          type="checkbox" name="glass[][]" id="Matt Lamination"
                                          value="Matt Lamination" @if(@in_array('Matt Lamination',@json_decode(@$order_detail->glass))) checked @endif> Matt Lamination</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss gloss" type="checkbox"
                                          id="spot_gloss" name="glass[][]"  value="Spot Gloss" @if(@in_array('Spot Gloss',@json_decode(@$order_detail->glass))) checked @endif> Spot Gloss</label>
                        </div>
                        <div class="checkbox">
                            <label><input class=" finish_gloss gloss spot-gloss"  type="checkbox" name="glass[][]" id=""
                                          value="Pearl Finish" @if(@in_array('Pearl Finish',@json_decode(@$order_detail->glass))) checked @endif>Pearl Finish</label>
                        </div>
                        <div class="checkbox">
                            <label><input class=" finish_gloss gloss spot-gloss"  type="checkbox" name="glass[][]" id=""
                                          value="No Finish" @if(@in_array('No Finish',@json_decode(@$order_detail->glass))) checked @endif>No Finish</label>
                        </div>
                        <div class="checkbox">
                            <label><input class=" finish_gloss gloss spot-gloss"  type="checkbox" name="glass[][]" id=""
                                          value="Perforation Line" @if(@in_array('Perforation Line',@json_decode(@$order_detail->glass))) checked @endif>Perforation Line</label>
                        </div>

                    </div>
                </div>
                </div>

            </div>
            <div class="col-md-6 col-xs-6 col-sm-12">
                <div class="form-group" style="display: flex">
                    <h4 style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Processing Colors:</h4>
                    <div style="display: block;margin-left: 15px">
                        <div class="checkbox" style="margin-top: -5px;">
                            <label><input type="checkbox"  class="first" name="first[][]" value="White" @if(@in_array('White',@json_decode(@$order_detail->first))) checked @endif > White</label>
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox"  class="first" name="first[][]" value="CMYK" @if(@in_array('CMYK',@json_decode(@$order_detail->first))) checked @endif> CMYK</label>
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox"  class="box_panton_color_checkbox first" name="first[][]" value="Panton Colour" @if(@in_array('Panton Colour',@json_decode(@$order_detail->first))) checked @endif>Panton Colour</label>

                            <input class="form-control  form-control-sm box-panton_color color @if(@$order_detail->color==null || @$order_detail->color==0  ) hide @endif" value="{{@$order_detail->color}}" name="color[][]" >
                        </div>

                    </div>
                </div>

                <div class="form-group">
                    <div style="display: flex"><h4 style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Extra Finishes:
                            :</h4>

                    <div class="row" style="display: block; margin-left: 15px">
                        <div class="checkbox">
                            <label><input class="circle-extra-finish extra_finishes" type="checkbox"  name="extra_finishes[][]" value="Spot Foil"                        @if(@in_array('Spot Foil',@json_decode(@$order_detail->extra_finishes))) checked @endif> Spot Foil
                            </label>
                        </div>
                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes" value="3D Raised UV" @if(@in_array('3D Raised UV',@json_decode(@$order_detail->extra_finishes))) checked @endif> 3D Raised UV
                            </label>
                        </div>
                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes" value="Embossing"    @if(@in_array('Embossing',@json_decode(@$order_detail->extra_finishes))) checked @endif> Embossing
                            </label>
                        </div>

                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes holographic-extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                          value="Spot cold foil" @if(@in_array('Spot cold foil',@json_decode(@$order_detail->extra_finishes))) checked @endif> Spot cold foil</label>
                        </div>

                        <div class="checkbox holographic-options" style="display: none" >

                            <div class="checkbox">
                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                              value="Plain" @if(@in_array('Plain',@json_decode(@$order_detail->extra_finishes))) checked @endif>Plain</label>
                            </div>
                            <div class="checkbox">
                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                              value="Silver" @if(@in_array('Silver',@json_decode(@$order_detail->extra_finishes))) checked @endif> Silver</label>
                            </div>
                            <div class="checkbox">
                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                              value="Gold" @if(@in_array('Gold',@json_decode(@$order_detail->extra_finishes))) checked @endif>Gold</label>
                            </div>
                            <div class="checkbox">
                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                              value="Holographic" @if(@in_array('Holographic',@json_decode(@$order_detail->extra_finishes))) checked @endif>Holographic</label>
                            </div>

                        </div>

{{--                        <div class="checkbox">--}}
{{--                            <label><input class="circle-extra-finish extra_finishes" name="extra_finishes[][]" type="checkbox" value="Metalized">--}}
{{--                                Metalized</label>--}}
{{--                        </div>--}}
{{--                        <div class="checkbox">--}}
{{--                            <label><input class="circle-extra-finish extra_finishes" name="extra_finishes[][]" type="checkbox" value="Clear - Only For Non-Cannabis">Clear - Only For Non-Cannabis</label>--}}
{{--                        </div>--}}
                    </div>
                    </div>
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
    <textarea class="form-control" name="special_requirement[]" rows="3" >{{@$order_detail->special_requirement}}
    </textarea>
</div>
    </div>
</div>


