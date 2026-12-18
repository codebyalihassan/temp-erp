    <tr>
        <td style=" background: #80eaacc4 !important;">
            <div class="col-md-12">
                <div class="row">
                    <div class="col-md-6-xs-6 col-sm-6">
                        <h3 style="display: flex; justify-content: end; font-size: 20px">
                            Credit Charge Unit Price ({{creditChargesInPercent()}}%):
                        </h3>
                    </div>
                    @for($i = 1; $i<=3; $i++)
                        <div class="col-md-2 col-xs-2 col-sm-2">
                            <input type="text" class="form-control credit_unit_price"
                                   value="" name="credit_unit_price[{{$key11}}][]"
                                   placeholder="Tier {{$i}}" readonly>
                        </div>
                    @endfor
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td style=" background: #80eaacc4 !important;">
            <div class="col-md-12">
                <div class="row">

                    <div class="col-md-6-xs-6 col-sm-6">

                        <h3 style="display: flex;justify-content: end;font-size: 20px">Credit Charge Total Price :</h3>
                    </div>
                    @for($i = 1; $i<=3; $i++)
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control credit_charge_total"
                               name="credit_charge_total[{{$key11}}][]"
                               value=""
                               placeholder="Tier {{$i}}" readonly>
                    </div>
                    @endfor
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td style=" background: #80eaacc4 !important;">
            <div class="col-md-12">
                <div class="row">

                    <div class="col-md-6-xs-6 col-sm-6">

                        <h3 style="display: flex;justify-content: end;font-size: 20px">Final Unit Price :</h3>
                    </div>
                    @for($i = 1; $i<=3; $i++)
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_unit_price_with_credit"
                               value="" name="final_unit_price_with_credit[{{$key11}}][]"
                               placeholder="Tier {{$i}}" readonly>
                    </div>
                    @endfor
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td style=" background: #80eaacc4 !important;">
            <div class="col-md-12">
                <div class="row">

                    <div class="col-md-6-xs-6 col-sm-6">

                        <h3 style="display: flex;justify-content: end;font-size: 20px">Final Total Price :</h3>
                    </div>
                    @for($i = 1; $i<=3; $i++)
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_total_price_with_credit"
                               value="" name="final_total_price_with_credit[{{$key11}}][]"
                               placeholder="Tier {{$i}}" readonly>
                    </div>
                    @endfor
                </div>
            </div>
        </td>
    </tr>
