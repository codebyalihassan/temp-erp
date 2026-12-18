<div class="sub_main_boxes2 newOp" style="display: flex; align-items: center; justify-content: space-between;">
    <div class="cards">
        <img src="" alt="box1" class="imagesection" style="width: 132px; height: 110px;">
        <p class="imagetextsection"></p>
    </div>
    <input type="hidden" class="imagesectionid" name="imageid[]" value="">
    <div class="dimension_append" style="display: flex;@if(dieLineAccessForQuery() && @$_REQUEST["id"] !== "banner") flex-direction: column; @endif">
    </div>
    <div style="display: grid;grid-template-columns: 1fr 1fr;grid-gap: 20px;align-items: flex-end; margin-left: 10px;">
        @if(dieLineAccessForQuery() && @$_REQUEST["id"] !== "banner")
            <div class="cadDiv" style="display: flex; flex-direction: column;">
                <label>CAD# No</label>
                <select required name="cad_no_id[]" class="cad_no_id" style="height:35px; font-size: 15px; ">
                    <option value="">Please Select</option>
                </select>
            </div>
            <div class="cadDiv" style="display: flex; flex-direction: column;">
                <label>Select Design</label>
                <select name="design_id[]" class="design_id" style="height:35px; font-size: 15px; ">
                    <option value="">Please Select</option>
                </select>
            </div>
        @endif

        @if(checkUserRoles("it_department"))
            <div style="display: flex; flex-direction: column;">
                <label>Previous Order</label>
                <select name="previous_order[]" class="previous_order" style="height:35px; font-size: 15px; ">
                    <option value="">Please Select</option>
                </select>
            </div>
        @endif
        <div class="reprint_order_wrapper" style="display: none; flex-direction: column;">
            <label>Reprint Order <span class="reprint_order_asterisk" style="color: red; display: none;">*</span></label>
            <select name="reprint_order_id[]" class="reprint_order_id" style="height:35px; font-size: 15px; width: 100%; ">
                <option value="">Please Select</option>
            </select>
        </div>
    </div>
</div>
