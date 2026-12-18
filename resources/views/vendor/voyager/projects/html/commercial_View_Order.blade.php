<div class="panel panel-bordered">
    <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
        <h3>Customer Order Form</h3>
        <h5> Order # {{$commercial_order->order_ref}}</h5>
        <hr>
        <h3>Company details</h3>
        <table style="width: 100%" class="table table-bordered">
            <tbody>
            <tr style="background: #ECECEC;height: 43px">
                <td class="heading">Company Name</td>
                <td class="heading">Sales Representative</td>
                <td class="heading">Job Date</td>
            </tr>
            <tr style="background: transparent;height: 43px">
                    <td class="body">{{@$commercial_order->customer->company_name}}</td>
                <td class="body">{{@$commercial_order->sale_represent->name}}</td>
            </tr>
            </tbody>
        </table>
        <table class="table table-striped fulltable" id="myTable"
               style="background-color: white">
            <tbody id="acc_table">
                @foreach($commercial_order->order_Detail as $key => $order)
                    <tr class="count">
                        <td>
                            @if($key == 0)
                                <div class="col-md-12">
                                    <h3 class=" "
                                        style="padding: 8px;margin-left:-16px;padding-left:44px;font-size:20px;border-radius: 26px;background-color: rgb(222, 222, 222);display: flex;justify-content: space-between">
                                        Project 1
                                        @if(!@$read)
                                            <div class="addline"
                                                 style="display: flex; padding-right: 50px; gap: 10px; align-items: center; cursor: pointer;">
                                                <img src="/img/plus.png" alt="add"
                                                     style="height: fit-content;">
                                                <p style="color: #0aacff;font-weight: 800;font-size: 12px;margin-top: 10px;">
                                                    Add New Project</p></div>
                                        @endif
                                    </h3>
                                </div>
                                <div style="margin-top: 100px">
                                    @include('vendor.voyager.commercial-orders.add_new_product', ['new' => false,"order"=>$order])
                                </div>

                            @else
                                <div class="MuiBox-root css-1opm0co"
                                     style="margin: 40px 0; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                    <div class="MuiBox-root css-70qvj9"
                                         style="height: 50px;">
                                        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root projectname">
                                            Project {{$key+1}}</h5>
                                    </div>

                                    @if(!@$read)
                                        <div class="inner_section delete"
                                             style="padding-right: 50px;">
                                            <img src="/img/delete.svg" alt="add">
                                        </div>
                                    @endif
                                </div>
                                @include('vendor.voyager.commercial-orders.add_new_product', ['new' => false])
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
