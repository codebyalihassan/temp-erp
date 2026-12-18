<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Product Material & Finishing Details</h5></div>
</div>
<div>
    <div class="col-md-12">
        <div class="row">

            <div class="col-md-6 col-xs-6 col-sm-6">
                <div class="form-group">
                    <label for="materialDropdown">Material:</label>
                    <select class="form-control" id="materialDropdown">
                        <option value="option1">Option 1</option>
                        <option value="option2">Option 2</option>
                        <option value="option3">Option 3</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="">Processing Colors:</label>
                    <div class="row" style="display: flex; ">
                        <div class="checkbox" style="margin-top: -5px;">
                            <label><input type="checkbox" value="color1"> White</label>
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox" value="color2"> CMYK</label>
                        </div>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" class="circle_panton_color_checkbox" value="color3"> Panton
                            Colour</label>
                        <input class="form-control hide form-control-sm circle_panton_color"
                               name="panton_color"></input>
                    </div>
                </div>

                <div class="form-group">
                    <label>Finishes:</label>
                    <div class="row" style="display: flex; ">
                        <div class="checkbox" style="margin-top: -5px;">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination  "
                                          type="checkbox" id="gloss_uv" value="gloss_uv"> Gloss UV</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination"
                                          type="checkbox" id="gloss_laminated" value="gloss_laminated"> Gloss
                                Laminated</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss circle-gloss_lamination"
                                          type="checkbox" id="dripp_off" value="dripp_off"> Dripp Off</label>
                        </div>

                    </div>

                    <div class="row" style="display: flex;">
                        <div class="checkbox" style="margin-top: -5px;">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination"
                                          type="checkbox" name="lamination" id="soft_lamination"
                                          value="soft_lamination"> Softouch Lamination</label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_lamination circle-gloss_lamination"
                                          type="checkbox" name="lamination" id="matt_lamination"
                                          value="matt_lamination"> Matt Lamination</label>
                        </div>
                    </div>

                    <div class="row">
                        <div class="checkbox">
                            <label><input class="circle-finishes circle-finish_gloss" type="checkbox"
                                          id="spot_gloss" value="spot_gloss"> Spot Gloss</label>
                        </div>
                    </div>

                </div>

                <div class="form-group">
                    <label for="materialDropdown">Direction:</label>
                    <select class="form-control" id="">
                        <option>Select Option</option>
                        <option value="1">1</option>
                        <option value="2">2</option>

                    </select>


                </div>
            </div>
            <div class="col-md-3 col-xs-6 col-sm-6">
                <label for="">Project Type:</label>
                <div class="row" style="display: flex; ">
                    <div class="radio" style="margin-top: -5px;">
                        <label><input type="radio" class="tearnotch" name="project_type" value="materialize">Metalized</label>
                    </div>
                    <div class="radio">
                        <label><input type="radio" class="tearnotch" name="project_type" value="offset">Off
                            Set</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="">Extra Finishes:</label>
                    <div class="row" style="display: flex; ">
                        <div class="checkbox">
                            <label><input class="circle-extra-finish " type="checkbox" value="color1"> Spot Foil
                            </label>
                        </div>
                        <div class="checkbox">
                            <label><input class="circle-extra-finish " type="checkbox" value="color3">Clear - Only
                                For Non-Cannabis</label>
                        </div>
                    </div>
                    <div class="row" style="display: flex; ">
                        <div class="checkbox">
                            <label><input class="circle-extra-finish " type="checkbox" value="color2">
                                Metalized</label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="materialDropdown">Core DIA:</label>
                    <select class="form-control">
                        <option>Select Option</option>
                        <option value="1">1</option>
                        <option value="2">3</option>

                    </select>


                </div>
            </div>


        </div>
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

    $('.circle_panton_color_checkbox').change(function () {
        $('.circle_panton_color').toggleClass('hide')
    })


    $('.circle-finishes').click(function () {
        this_val = $(this).val();

        if ($(this).hasClass("circle-finish_lamination")) {
            $('.circle-finish_lamination').prop('checked', false);
            $(this).prop('checked', true)
        }
        if ($(this).hasClass("circle-finish_gloss")) {
            $('.circle-finish_gloss').prop('checked', false);
            $(this).prop('checked', true)
        }
        if ($(this).hasClass("circle-gloss_lamination")) {
            $('.circle-gloss_lamination').prop('checked', false);
            $(this).prop('checked', true)
        }
    })

    $('.circle-extra-finish').click(function () {
        $('.circle-extra-finish').prop('checked', false);
        $(this).prop('checked', true)

    })

</script>
