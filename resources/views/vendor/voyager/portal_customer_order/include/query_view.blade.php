@php
    $enable=0;
@endphp
@include('vendor.voyager.us_customer_order_leatest.company_detail')

<table class="table table-striped fulltable" id="myTable">
    <thead>

    </thead>
    <tbody id="acc_table">
    <tr>
        <td>
                    @php
                        $dt = $invoice_detail;
                        $order_detail=$dt->MainRfqQueryDetail;
                        $order_detail->usOrderdelImg = $dt->us_orderdel_img;
                    @endphp
                    <div
                            style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px">
                        <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                            Project no. 1</p>
                    </div>
                    @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')
                    @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                    @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
        </td>
    </tr>
    </tbody>
</table>