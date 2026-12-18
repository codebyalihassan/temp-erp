
<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Project Details</h5></div>
</div>
<div>

    <div class="col-md-12">
        <div class="row">

            <div class="col-md-6 col-xs-6 col-sm-6">
                <label>Shipping</label>
                <select class="form-control shipping_charges_select" name="shipping[]">
                    <option value="">Please Select</option>
                    <option value="The shipping charge will be applied separately.">The shipping charge will be applied separately.</option>
                    <option value="FREE SHIPPING (Your order is eligible for free shipping)">FREE SHIPPING (Your order is eligible for free shipping)</option>
                </select>
            </div>

            <div class="col-md-2 col-xs-2 col-sm-2" >
                <label>Shipping Charges</label>
                <input type="number" class="form-control shipping_charges" readonly value="0" required name="shipping_charges[]">
            </div>
            <div class="col-md-4 col-xs-4 col-sm-4">
                <label>Turnaround Time</label>
                <input type="text" class="form-control " required name="time[]">
            </div>


        </div>
    </div>
    <div class="col-md-12">
        <div class="row">

            <div class="col-md-6 col-xs-6 col-sm-6">
                <label>Project Name</label>
                <input type="text" class="form-control project_name" required name="job_name[]">
            </div>
            <div class="col-md-3 col-xs-6 col-sm-6">
                <label>Number of Sku</label>
                <input type="number" class="form-control no_of_sku2" required name="no_of_sku[]">
            </div>


        </div>
    </div>

    <div class="col-md-12">

        <table style="width: 100%">
            <thead>
            <tr>
                <th>
                    <div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <label>Sku Name</label>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier 1</label>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier 2</label>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <label>Tier 3</label>
                            </div>

                        </div>
                    </div>

                </th>

            </tr>

            </thead>
            <tbody class="appendsku2">
            <tr><td><div class="col-md-12">
                        <div class="row">

                            <div class="col-md-6 col-xs-6 col-sm-6">
                                <input type="text" class="form-control sku_name" required name="sku_name[][]" placeholder="Sku Name">
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <select class="qty form-control sku_qty1" required name="sku_qty1[][]" placeholder="Tier 2">
                                </select>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <select class="qty form-control sku_qty2" required name="sku_qty2[][]" placeholder="Tier 2">
                                </select>
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <select class="qty form-control sku_qty3" required name="sku_qty3[][]" placeholder="Tier 2">
                                </select>
                            </div>
                        </div>
                    </div></td></tr>
            </tbody>
            <tr><td><div class="col-md-12">
                        <div class="row">

                            <div class="col-md-4 col-xs-4 col-sm-4">
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                Total Qty
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text"  class="form-control total_sku1" placeholder="Tier 1">
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text"  class="form-control total_sku2" placeholder="Tier 2">
                            </div>
                            <div class="col-md-2 col-xs-2 col-sm-2">
                                <input type="text"  class="form-control total_sku3" placeholder="Tier 3">
                            </div>
                        </div>
                    </div></td></tr>


        </table>
    </div>



</div>

<div class="MuiBox-root css-1opm0co"
     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
    <div class="MuiBox-root css-70qvj9" style="height: 50px;">
        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
            Product Material & Finishing Details</h5></div>
</div>

<div class="col-md-12">
    <div class="row">
        <div class="form-group" style="display: flex">

            <div class="col-md-6 col-xs-6 col-sm-12 all_append">









            </div>

        </div>
    </div>
</div>
