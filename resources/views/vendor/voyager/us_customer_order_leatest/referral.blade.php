@if($isReferral)
    <tr>
        <td style=" background: #eac465 !important;">
            <div class="col-md-12">
                <div class="row">
                    @php

                        $selectedPercentageReferral =$order_detail->referral_percentage ?? $order_taking->customer->referral_commission;
                    @endphp
                    <div class="col-md-6-xs-6 col-sm-6">
                        <h3 style="display: flex; justify-content: end; font-size: 20px">
                            Referral Unit Price:
                            <select name="referral_percentage[]" class="percentagemain form-control"
                                    style="width: 22%;margin-left: 10px;font-size: 16px;">
                                <option value="">Select Option</option>
                                @for ($i = 0; $i <= referralPercentageLimit(); $i++)
                                    <option @if($selectedPercentageReferral==$i) selected
                                            @endif value="{{ $i }}">{{ $i }} %
                                    </option>
                                @endfor
                            </select>
                        </h3>

                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control referral_unitprice"
                               name="referral_unitprice[{{$key11}}][]"
                               value=""
                               placeholder="Tier 1" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control referral_unitprice"
                               name="referral_unitprice[{{$key11}}][]"
                               value=""
                               placeholder="Tier 2" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control referral_unitprice"
                               name="referral_unitprice[{{$key11}}][]"
                               value=""
                               placeholder="Tier 3" readonly>
                    </div>
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td style=" background: #eac465 !important;">
            <div class="col-md-12">
                <div class="row">

                    <div class="col-md-6-xs-6 col-sm-6">

                        <h3 style="display: flex;justify-content: end;font-size: 20px">Referral Total Price :</h3>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control referral_totalprice"
                               name="referral_totalprice[{{$key11}}][]"
                               value=""
                               placeholder="Tier 1" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control referral_totalprice"
                               name="referral_totalprice[{{$key11}}][]"
                               value=""
                               placeholder="Tier 2" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control referral_totalprice"
                               name="referral_totalprice[{{$key11}}][]"
                               value=""
                               placeholder="Tier 3" readonly>
                    </div>
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td style=" background: #eac465 !important;">
            <div class="col-md-12">
                <div class="row">

                    <div class="col-md-6-xs-6 col-sm-6">

                        <h3 style="display: flex;justify-content: end;font-size: 20px">Final Unit Price @if($isCreditCharge) With Referral @endif :</h3>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_unit_price" name="final_unit_price[{{$key11}}][]"
                               value=""
                               placeholder="Tier 1" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_unit_price" name="final_unit_price[{{$key11}}][]"
                               value=""
                               placeholder="Tier 2" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_unit_price" name="final_unit_price[{{$key11}}][]"
                               value=""
                               placeholder="Tier 3" readonly>
                    </div>
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td style=" background: #eac465 !important;">
            <div class="col-md-12">
                <div class="row">

                    <div class="col-md-6-xs-6 col-sm-6">

                        <h3 style="display: flex;justify-content: end;font-size: 20px">Final Total Price @if($isCreditCharge) With Referral @endif :</h3>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_total_price" name="final_total_price[{{$key11}}][]"
                               value=""
                               placeholder="Tier 1" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_total_price" name="final_total_price[{{$key11}}][]"
                               value=""
                               placeholder="Tier 2" readonly>
                    </div>
                    <div class="col-md-2 col-xs-2 col-sm-2">
                        <input type="text" class="form-control final_total_price" name="final_total_price[{{$key11}}][]"
                               value=""
                               placeholder="Tier 3" readonly>
                    </div>
                </div>
            </div>
        </td>
    </tr>
@endif
@if($isCreditCharge)
    @include("vendor.voyager.us_customer_order_leatest.credit-charge")
@endif
