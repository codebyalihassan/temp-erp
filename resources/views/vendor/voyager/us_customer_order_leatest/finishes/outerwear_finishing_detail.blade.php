<style>
    label {
        font-size: 17px;
    }

</style>

<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Product Material & Finishing Details</h5></div>
</div>


<div class="col-md-12">
    <div class="row">

        <div class="col-md-6 col-xs-6 col-sm-12">


            {{--            <div class="form-group" style="display: flex">--}}
            {{--                <div><h4--}}
            {{--                        style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">--}}
            {{--                        Material:</h4></div>--}}
            {{--                <select class="form-control" id="materialDropdown" required name="board_id[]" style="margin-left: 10px">--}}
            {{--                    <option value="">Select Option</option>--}}
            {{--                    @foreach($material2 as $rec)--}}
            {{--                        <option value="{{$rec->id}}" @if(@$order_detail->board_id==$rec->id) selected @endif>{{$rec->product_name}}</option>--}}
            {{--                    @endforeach--}}
            {{--                </select>--}}

            {{--            </div>--}}

            {{--            <div class="form-group" style="display: flex">--}}
            {{--                <div><h4--}}
            {{--                        style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">--}}
            {{--                        Processing Colors:</h4></div>--}}

            {{--                <div class="row">--}}
            {{--                    <div class="checkbox" style="margin-top: -5px;">--}}
            {{--                        <label><input type="checkbox" name="first[][]" class="first" value="White" @if(@in_array('White',@json_decode(@$order_detail->first))) checked @endif>White</label>--}}
            {{--                    </div>--}}
            {{--                    <div class="checkbox">--}}
            {{--                        <label><input type="checkbox" name="first[][]"  class="first" value="CMYK" @if(@in_array('CMYK',@json_decode(@$order_detail->first))) checked @endif>CMYK</label>--}}
            {{--                    </div>--}}
            {{--                    <div class="checkbox">--}}
            {{--                        <label><input type="checkbox"  class="box_panton_color_checkbox first" name="first[][]" value="Panton Colour" @if(@in_array('Panton Colour',@json_decode(@$order_detail->first))) checked @endif>Panton Colour</label>--}}
            {{--                        <input class="form-control  form-control-sm box-panton_color color @if(@$order_detail->color==null || @$order_detail->color==0  ) hide @endif" value="{{@$order_detail->color}}" name="color[][]" >--}}
            {{--                    </div>--}}
            {{--                </div>--}}

            {{--            </div>--}}
{{--            @dd($order_detail)--}}
                        <div class="form-group" style="display: flex">
                            <div><h4
                                    style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    Size:</h4></div>
                            <select class="form-control gloss" id="materialDropdown"   name="gloss[][]" required>
                                <option value="">Please Select</option>
                                <option value="Small" @if(@in_array('Small',@json_decode(@$order_detail->glass))) selected @endif>Small</option>
                                <option value="Medium" @if(@in_array('Medium',@json_decode(@$order_detail->glass))) selected @endif>Medium</option>
                                <option value="Large" @if(@in_array('Large',@json_decode(@$order_detail->glass))) selected @endif>Large</option>
                                <option value="X L" @if(@in_array('X L',@json_decode(@$order_detail->glass))) selected @endif>X L</option>
                                <option value="2X L" @if(@in_array('2X L',@json_decode(@$order_detail->glass))) selected @endif>2X L</option>
                                <option value="3X L" @if(@in_array('3X L',@json_decode(@$order_detail->glass))) selected @endif>3X L</option>
                                <option value="4X L" @if(@in_array('4X L',@json_decode(@$order_detail->glass))) selected @endif>4X L</option>
                                <option value="5X L" @if(@in_array('5X L',@json_decode(@$order_detail->glass))) selected @endif>5X L</option>
                            </select>

                        </div>



                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class="finishes finish_gloss gloss_lamination gloss" name="glass[][]" type="checkbox"--}}
                    {{--                                      id="" value="Gloss Laminated" @if(@in_array('Gloss Laminated',@json_decode(@$order_detail->glass))) checked @endif> Gloss Laminated</label>--}}
                    {{--                    </div>--}}
                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class="finishes finish_gloss gloss_lamination gloss" name="glass[][]" type="checkbox"--}}
                    {{--                                      id="" value="Drip off" @if(@in_array('Drip off',@json_decode(@$order_detail->glass))) checked @endif> Drip Off</label>--}}
                    {{--                    </div>--}}

                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class="finishes finish_lamination gloss_lamination gloss" name="glass[][]" type="checkbox"--}}
                    {{--                                      id="" value="Softouch Lamination" @if(@in_array('Softouch Lamination',@json_decode(@$order_detail->glass))) checked @endif> Softouch Lamination</label>--}}
                    {{--                    </div>--}}
                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class="finishes finish_lamination gloss_lamination gloss" name="glass[][]" type="checkbox"--}}
                    {{--                                      id="" value="Matt Lamination" @if(@in_array('Matt Lamination',@json_decode(@$order_detail->glass))) checked @endif> Matt Lamination</label>--}}
                    {{--                    </div>--}}

                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class=" finish_gloss gloss spot-gloss"  type="checkbox" name="glass[][]" id=""--}}
                    {{--                                      value="Spot Gloss" @if(@in_array('Spot Gloss',@json_decode(@$order_detail->glass))) checked @endif> Spot Gloss</label>--}}
                    {{--                    </div>--}}
                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class=" finish_gloss gloss spot-gloss"  type="checkbox" name="glass[][]" id=""--}}
                    {{--                                      value="Pearl Finish" @if(@in_array('Pearl Finish',@json_decode(@$order_detail->glass))) checked @endif>Pearl Finish</label>--}}
                    {{--                    </div>--}}
                    {{--                    <div class="checkbox">--}}
                    {{--                        <label><input class=" finish_gloss gloss spot-gloss"  type="checkbox" name="glass[][]" id=""--}}
                    {{--                                      value="No Finish" @if(@in_array('No Finish',@json_decode(@$order_detail->glass))) checked @endif>No Finish</label>--}}
                    {{--                    </div>--}}


        {{--        <div class="col-md-6 col-xs-6 col-sm-6">--}}
        {{--            <div class="form-group">--}}
        {{--                <div style="display: flex"><h4 style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Extra Finishes:--}}
        {{--                    </h4>--}}
        {{--                    <div class="row" style="display: block; margin-left: 15px">--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-finish finish-embose bossing" name="bossing[][]" type="checkbox"--}}
        {{--                                          value="Embossing" @if(@in_array('Embossing',@json_decode(@$order_detail->bossing))) checked @endif> Embossing</label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-finish finish-embose bossing" name="bossing[][]" type="checkbox"--}}
        {{--                                          value="Deep Embossing" @if(@in_array('Deep Embossing',@json_decode(@$order_detail->bossing))) checked @endif> Deep Embossing</label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-finish finish-cutting cut" name="cut[][]" type="checkbox"--}}
        {{--                                          value="Die Cutting" @if(@in_array('Die Cutting',@json_decode(@$order_detail->cut))) checked @endif> Die Cutting</label>--}}
        {{--                        </div>--}}

        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-finish finish-cutting cut" name="cut[][]" type="checkbox"--}}
        {{--                                          value="Gallutation" @if(@in_array('Gallutation',@json_decode(@$order_detail->cut))) checked @endif> Gallutation</label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="3D Raised UV" @if(@in_array('3D Raised UV',@json_decode(@$order_detail->extra_finishes))) checked @endif> 3D Raised UV--}}
        {{--                            </label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Inside Printing" @if(@in_array('Inside Printing',@json_decode(@$order_detail->extra_finishes))) checked @endif> Inside Printing--}}
        {{--                            </label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Plastic CR Lock" @if(@in_array('Plastic CR Lock',@json_decode(@$order_detail->extra_finishes))) checked @endif> Plastic CR Lock       </label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Hot Foil" @if(@in_array('Hot Foil',@json_decode(@$order_detail->extra_finishes))) checked @endif> Hot Foil </label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Window PVC" @if(@in_array('Window PVC',@json_decode(@$order_detail->extra_finishes))) checked @endif> Window PVC</label>--}}
        {{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Window Die Cut" @if(@in_array('Window Die Cut',@json_decode(@$order_detail->extra_finishes))) checked @endif> Window Die Cut     </label>                 </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Debossing" @if(@in_array('Debossing',@json_decode(@$order_detail->extra_finishes))) checked @endif> Debossing</label>--}}
        {{--                        </div>--}}


        {{--                        --}}{{--                        <div class="checkbox">--}}
        {{--                        --}}{{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                        --}}{{--                                          value="Spot cold foil Gold" @if(@in_array('Spot cold foil Gold',@json_decode(@$order_detail->extra_finishes))) checked @endif> Spot cold foil Gold</label>--}}
        {{--                        --}}{{--                        </div>--}}
        {{--                        --}}{{--                        <div class="checkbox">--}}
        {{--                        --}}{{--                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                        --}}{{--                                          value="Spot cold foil silver" @if(@in_array('Spot cold foil silver',@json_decode(@$order_detail->extra_finishes))) checked @endif> Spot cold foil silver</label>--}}
        {{--                        --}}{{--                        </div>--}}
        {{--                        <div class="checkbox">--}}
        {{--                            <label><input class="extra-mylor-finish extra_finishes holographic-extra_finishes" name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                          value="Spot cold foil" @if(@in_array('Spot cold foil',@json_decode(@$order_detail->extra_finishes))) checked @endif> Spot cold foil</label>--}}
        {{--                        </div>--}}

        {{--                        <div class="checkbox holographic-options" style="display: none" >--}}

        {{--                            <div class="checkbox">--}}
        {{--                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                              value="Plain" @if(@in_array('Plain',@json_decode(@$order_detail->extra_finishes))) checked @endif>Plain</label>--}}
        {{--                            </div>--}}
        {{--                            <div class="checkbox">--}}
        {{--                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                              value="Silver" @if(@in_array('Silver',@json_decode(@$order_detail->extra_finishes))) checked @endif> Silver</label>--}}
        {{--                            </div>--}}
        {{--                            <div class="checkbox">--}}
        {{--                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                              value="Gold" @if(@in_array('Gold',@json_decode(@$order_detail->extra_finishes))) checked @endif>Gold</label>--}}
        {{--                            </div>--}}
        {{--                            <div class="checkbox">--}}
        {{--                                <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]" type="checkbox" name="extra_finishes"--}}
        {{--                                              value="Holographic" @if(@in_array('Holographic',@json_decode(@$order_detail->extra_finishes))) checked @endif>Holographic</label>--}}
        {{--                            </div>--}}

        {{--                        </div>--}}
        {{--                    </div>--}}
        {{--                </div>--}}
        {{--            </div>--}}






        {{--            <div class="form-group" style="display: flex">--}}
        {{--                <div><h4--}}
        {{--                        style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">--}}
        {{--                        Standard Process:</h4></div>--}}

        {{--                <div class="row" style="display: block; margin-left: 15px">--}}
        {{--                    <div class="checkbox">--}}
        {{--                        <label><input type="checkbox" name="pasting[][]" class="pasting" value="No Pasting" @if(@in_array('No Pasting',@json_decode(@$order_detail->pasting))) checked @endif> No Pasting</label>--}}
        {{--                    </div>--}}
        {{--                    <div class="checkbox">--}}
        {{--                        <label><input type="checkbox" name="pasting[][]" class="pasting" value="Side Pasting" @if(@in_array('Side Pasting',@json_decode(@$order_detail->pasting))) checked @endif> Side Pasting</label>--}}
        {{--                    </div>--}}
        {{--                    <div class="checkbox">--}}
        {{--                        <label><input type="checkbox" name="pasting[][]" class="pasting" value="Auto Lock Bottom" @if(@in_array('Auto Lock Bottom',@json_decode(@$order_detail->pasting))) checked @endif>Auto Lock Bottom</label>--}}
        {{--                    </div>--}}

        {{--                    <div class="checkbox">--}}
        {{--                        <label><input type="checkbox" name="pasting[][]" class="pasting" value="Snap Lock Bottom" @if(@in_array('Snap Lock Bottom',@json_decode(@$order_detail->pasting))) checked @endif>Snap Lock Bottom</label>--}}
        {{--                    </div>--}}


        {{--                </div>--}}

        {{--            </div>--}}
        {{--        </div>--}}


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



