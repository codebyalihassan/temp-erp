<div class="panel panel-bordered">
    <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
        @include('vendor.voyager.us_customer_order_leatest.company_detail')
        <table class="table table-striped fulltable" id="myTable">
            <thead>
            </thead>
            <tbody id="acc_table">
            <?php $subType = true;$enable=0; $projectView = true; ?>


            @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                <tr class="count" data="{{$key11}}">
                    <td>
                        <div
                            style="width: 100%;height: 50px;background: #DEDEDE;margin-bottom: 10px">
                            <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                Project no.{{$key11+1}}</p>
                        </div>
                        @php
                            $response=@$order_detail->sinalite_detail;
                            $subType = $order_detail->type != 5 ? $subType && @$order_detail->usOrderdelImg->name : $subType;
                        @endphp
                        @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')
                        @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                        @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div style="display: flex;margin: 20px;margin-left: 45%;padding: 11px;">
            @if($order_taking->status_order==0 && @$subType && strpos(request()->url(), 'us-customer-order-latests') !== false)
                @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('sales'))

                    <form action="{{url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id)}}"
                          method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="dieline_proceed" value="1">
                        <center>
                            <button type="submit" class="btn btn-success">Proceed to Dieline</button>
                        </center>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>
