<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Product Material & Finishing Details</h5></div>
</div>


<div class="col-md-12">
    <div class="row">

        <div class="col-md-6 col-xs-6 col-sm-6">
            <div class="form-group" style="display: flex">
                <div><h4
                        style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                        Material:</h4></div>
                <select class="form-control board_id" id="materialDropdown" name="board_id[]" required style="margin-left: 10px">
                    <option value="">Select Option</option>
                    @foreach($material1 as $rec)
                        <option value="{{$rec->id}}"
                                @if(@$order_detail->board_id==$rec->id) selected @endif>{{$rec->product_name}}</option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex"><h4
                    style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                    Zipper:</h4>
                <div class="row" style="display: flex;padding: 10px 30px; ">
                    <div class="radio" style="margin-top: -5px;">
                        <label><input type="checkbox" class=" zipper" name="zipper[][]" value="Child Resistant"
                                      @if(@$order_detail->zipper=='Child Resistant') checked @endif>Child
                            Resistant</label>
                    </div>
                    <div class="radio">
                        <label><input type="checkbox" class=" zipper" name="zipper[][]" value="Press to close standard"
                                      @if(@$order_detail->zipper=='Press to close standard') checked @endif>Press
                            to close standard</label>
                    </div>
                    <div class="radio">
                        <label><input type="checkbox" class=" zipper" name="zipper[][]" value="Easy Open Zipper"
                                      @if(@$order_detail->zipper=='Easy Open Zipper') checked @endif>Easy Open
                            Zipper</label>
                    </div>
                </div>
            </div>
            <div class="form-group" style="display: flex">
                <div style="display: flex"><h4
                        style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                        Finishes:</h4>
                    <div class="row" style="display: block; ">
                        <?php $orderDetailGlass = @$order_detail->glass && json_decode($order_detail->glass) ? json_decode($order_detail->glass) : []; ?>
{{--                     @dd($orderDetailGlass)--}}
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination  gloss"
                                          type="checkbox" id="gloss_uv" name="gloss[][]" value="Gloss"
                                          @if(in_array('Gloss',$orderDetailGlass)) checked @endif> Gloss</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination gloss"
                                          type="checkbox" id="gloss_laminated" name="gloss[][]"
                                          value="Matte" @if(in_array('Matte',$orderDetailGlass)) checked @endif>
                                Matte</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination gloss"
                                          type="checkbox" id="dripp_off" name="gloss[][]" value="Softtouch"
                                          @if(in_array('Softtouch',$orderDetailGlass)) checked @endif> Softtouch</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination gloss"
                                          type="checkbox" name="gloss[][]" id="Matte + Spot UV"
                                          value="Matte + Spot UV"
                                          @if(in_array('Matte + Spot UV',$orderDetailGlass)) checked @endif> Matte +
                                Spot UV</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination gloss"
                                          type="checkbox" name="gloss[][]" id="Softtouch + SpotUv"
                                          value="Softtouch + SpotUv"
                                          @if(in_array('Softtouch + SpotUv',$orderDetailGlass)) checked @endif>
                                Softtouch + SpotUv</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination gloss"
                                          type="checkbox" name="gloss[][]" id="No Finish"
                                          value="No Finish"
                                          @if(in_array('No Finish',$orderDetailGlass)) checked @endif>
                                No Finish</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination gloss"
                                          type="checkbox" name="gloss[][]" id="Drip Off"
                                          value="Drip Off"
                                          @if(@in_array('Drip Off', $orderDetailGlass, true) || @in_array('Drip off', $orderDetailGlass, true)) checked @endif>
                                Drip Off</label>
                        </div>

                    </div>
                </div>
            </div>

            <div style="display: flex"><h4
                    style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                    Thickness:</h4>
                <div class="row" style="display: flex;padding: 10px 30px; ">
                    <label for="">Micron:</label>
                    <select class="micron_dropdown micro" name="micro[][]" id="" required style="font-size: 17px">
                        <option>Select Option</option>
                        <option value="80" @if(@$order_detail->thickness_micro==80) selected @endif >80</option>
                        <option value="90" @if(@$order_detail->thickness_micro==90) selected @endif>90</option>
                        <option value="100" @if(@$order_detail->thickness_micro==100) selected @endif>100</option>
                        <option value="110" @if(@$order_detail->thickness_micro==110) selected @endif>110</option>
                        <option value="120" @if(@$order_detail->thickness_micro==120) selected @endif>120</option>
                        <option value="130" @if(@$order_detail->thickness_micro==130) selected @endif>130</option>
                        <option value="140" @if(@$order_detail->thickness_micro==140) selected @endif>140</option>
                        <option value="150" @if(@$order_detail->thickness_micro==150) selected @endif>150</option>
                    </select>


                    <label for="">Mil:</label>
                    <input type="text" class="mil" name="mil[][]" value="{{@$order_detail->thickness_mil}}" readonly
                           style="font-size: 17px;width: 40%">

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
                    <span class=" hang-holeextra @if(@$order_detail->hanghole!=1) hide @endif" style="display: flex">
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

            <div style="display: flex"><h4
                    style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                    Extra Finishes:</h4>
                <div class="row" style="display: block;padding: 10px 30px; ">

                    <?php
                        $orderDetailExtraFinishes = @$order_detail->extra_finishes && json_decode($order_detail->extra_finishes) ? json_decode($order_detail->extra_finishes) : [];
                        ?>
                    <div class="checkbox" style="margin-top: -5px;">
                        <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]"
                                      type="checkbox"
                                      value="Spot Foil"
                                      @if(in_array('Spot Foil',$orderDetailExtraFinishes)) checked @endif>
                            Spot Foil </label></div>
                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]"
                                      type="checkbox"
                                      value="Spot Matte"
                                      @if(in_array('Spot Matte',$orderDetailExtraFinishes)) checked @endif>
                            Spot Matte </label>
                    </div>
                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]"
                                      type="checkbox" name="extra_finishes"
                                      value="Tactile Feel"
                                      @if(in_array('Tactile Feel',$orderDetailExtraFinishes)) checked @endif>
                            Tactile Feel </label>
                    </div>

                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]"
                                      type="checkbox" name="extra_finishes"
                                      value="Window"
                                      @if(in_array('Window',$orderDetailExtraFinishes)) checked @endif>
                            Window</label>
                    </div>
                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[][]"
                                      type="checkbox" name="extra_finishes"
                                      value="Valve"
                                      @if(in_array('Valve',$orderDetailExtraFinishes)) checked @endif>
                            Valve</label>
                    </div>
                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes"
                                      name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                      value="3D Raised UV"
                                      @if(in_array('3D Raised UV',$orderDetailExtraFinishes)) checked @endif>
                            3D Raised UV</label>
                    </div>

                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes holographic-extra_finishes"
                                      name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                      value="Spot cold foil"
                                      @if(in_array('Spot cold foil',$orderDetailExtraFinishes)) checked @endif>
                            Spot cold foil</label>
                    </div>



                    <div class="checkbox holographic-options" style="display: none">

                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes" name="extra_finishes[]" type="checkbox" value="Plain"

                            @if(in_array('Plain',$orderDetailExtraFinishes)) checked @endif>Plain</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]"
                                          type="checkbox" name="extra_finishes"
                                          value="Silver"
                                          @if(in_array('Silver',$orderDetailExtraFinishes)) checked @endif>
                                Silver</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]"
                                          type="checkbox" name="extra_finishes"
                                          value="Gold"
                                          @if(in_array('Gold',$orderDetailExtraFinishes)) checked @endif>Gold</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="extra-mylor-finish extra_finishes " name="extra_finishes[][]"
                                          type="checkbox" name="extra_finishes"
                                          value="Holographic"
                                          @if(in_array('Holographic',$orderDetailExtraFinishes)) checked @endif>Holographic</label>
                        </div>

                    </div>
                    <div class="checkbox">
                        <label><input class="extra-mylor-finish extra_finishes "
                                      name="extra_finishes[][]" type="checkbox" name="extra_finishes"
                                      value="Inside Printing"
                                      @if(in_array('Inside Printing',$orderDetailExtraFinishes)) checked @endif>
                            Inside Printing</label>
                    </div>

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
    <textarea class="form-control" name="special_requirement[]" rows="3">{{@$order_detail->special_requirement}}

    </textarea>
</div>


<script>
    $(document).ready(function () {
        $('#customerSampleCheckbox').change(function () {
            if (this.checked) {
                $('#sampleUpload').show();
            } else {
                $('#sampleUpload').hide();
            }
        });

    });
    $('.tearnotch').click(function () {
        if ($(this).prop("checked") == true) {
            $(this).closest('tr').find('.tearnotch').prop('checked', false);
            $(this).prop('checked', true)
        } else {
            $(this).closest('tr').find('.tearnotch').prop('checked', false);
            $(this).prop('checked', false)
        }

    });
    $('.zipper').click(function () {
        if ($(this).prop("checked") == true) {
            $(this).closest('tr').find('.zipper').prop('checked', false);
            $(this).prop('checked', true)
        } else {
            $(this).closest('tr').find('.zipper').prop('checked', false);
            $(this).prop('checked', false)
        }
    });

    $('.hanghole_type').click(function () {
        if ($(this).prop("checked") == true) {
            $(this).closest('tr').find('.hanghole_type').prop('checked', false);
            $(this).prop('checked', true)
        } else {
            $(this).closest('tr').find('.hanghole_type').prop('checked', false);
            $(this).prop('checked', false)
        }
    });

    $('.mylor-finish').click(function () {
        if ($(this).prop("checked") == true) {
            $(this).closest('tr').find('.mylor-finish').prop('checked', false);
            $(this).prop('checked', true)
        } else {
            $(this).closest('tr').find('.mylor-finish').prop('checked', false);
            $(this).prop('checked', false)
        }
    })

    $('.extra-mylor-finish').click(function () {


        if ($(this).prop("checked") == true) {
            /*
                        $(this).closest('tr').find('.extra-mylor-finish').prop('checked', false);
            */
            $(this).prop('checked', true)
        } else {
            // $(this).closest('tr').find('.extra-mylor-finish').prop('checked', false);
            $(this).prop('checked', false)
        }
    })

    $('.barrier-matirial').click(function () {
        if ($(this).prop("checked") == true) {
            $(this).closest('tr').find('.barrier-matirial').prop('checked', false);
            $(this).prop('checked', true)
        } else {
            $(this).closest('tr').find('.barrier-matirial').prop('checked', false);
            $(this).prop('checked', false)
        }
    })


    $('.hanghole').click(function () {
        if ($(this).prop("checked") == true) {
            $(this).closest('tr').find('.hanghole').prop('checked', false);
            $(this).prop('checked', true)
            var hanghole_val = $(this).val();

            if (hanghole_val == 'Yes') {

                $(this).closest('tr').find('.hang-holeextra').removeClass('hide')
            } else {
                $(this).closest('tr').find('.hang-holeextra').addClass('hide')

            }
        } else {
            $(this).closest('tr').find('.hanghole').prop('checked', false);
            $(this).prop('checked', false)
            $(this).closest('tr').find('.hang-holeextra').addClass('hide')

        }
        // alert('ok');
// alert(hanghole_val);

        // $(this).closest('tr').find('.barrier-matirial').prop('checked', false);
        // $(this).prop('checked', true)
    })


    $('.micron_dropdown').change(function () {
        var micron_val = $(this).val();
        if ($.isNumeric(micron_val) && Math.floor(micron_val) == micron_val) {
            var mili_val = (micron_val / 25.4).toFixed(3);

            $(this).closest('tr').find('.mil').val(mili_val)
        } else {
            $(this).closest('tr').find('.mil').val('')
        }


    })

</script>
