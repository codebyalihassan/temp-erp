@if(strpos(request()->url(),"calculate_price"))
<div id="maindevdelete" style="padding-top:1px !important;">
    <style>
        td {
            text-align: center;
        }
    </style>
        <style>
            #maindevdelete {
                display: none;
                background-color: lightblue;
                padding: 20px;
                margin-top: 10px;
            }
            .linetr{
               border: 1px solid black;
             }

        </style>
    <div class="panel-group" id="accordion" style="margin-top: 43px;">
        @php
            $detaildeleted = json_decode($order_taking->delete_details());
        @endphp

        @foreach($detaildeleted as $key => $singledetail)
            @php
                $typeproduct=\App\Models\UsCustomerOrderImg::find($singledetail->image);
                $material=\App\Models\UsOrderMaterial::find($singledetail->board_id);

        $wps = json_decode($singledetail->wps);
        $weight = json_decode($singledetail->single_unit_weight);
            @endphp

            <div class="panel panel-default">
                <!-- Panel Heading -->
                <div class="panel-heading" style="cursor: pointer;" data-toggle="collapse" data-target="#project{{$key}}">
                    <h4 class="panel-title" style="font-weight: 800; color: green;">
                        Delete Project {{$key + 1}}
                    </h4>
                </div>

                <!-- Collapsible Content -->
                <div id="project{{$key}}" class="panel-collapse collapse">
                    <table class="table table-hover" style="font-weight: 600; font-size: 17px; border: 1px solid black;">
                        <tbody>
                        <tr class="linetr">
                            <td class="linetr" style="font-weight: 800">Name</td>
                            <td class="linetr" colspan="2"><b>{{$singledetail->job_name}}</b></td>
                            <td class="linetr" style="font-weight: 800">{{@$weight[0]}} g</td>
                        </tr>
                        <tr>
                            <td class="linetr">#</td>
                            <td class="linetr" style="font-weight: 800">T1</td>
                            <td class="linetr" style="font-weight: 800">T2</td>
                            <td class="linetr" style="font-weight: 800">T3</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">Qty</td>
                            <td class="linetr">{{array_sum(json_decode($singledetail->sku_qty1))}}</td>
                            <td class="linetr">{{array_sum(json_decode($singledetail->sku_qty2))}}</td>
                            <td class="linetr">{{array_sum(json_decode($singledetail->sku_qty3))}}</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">WPS</td>
                            <td class="linetr">{{@$wps[0]}} kg</td>
                            <td class="linetr">{{@$wps[1]}} kg</td>
                            <td  class="linetr">{{@$wps[2]}} kg</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">Calculated</td>
                            <td class="linetr">{{$singledetail->actual_cost1}}</td>
                            <td class="linetr">{{$singledetail->actual_cost2}}</td>
                            <td class="linetr">{{$singledetail->actual_cost3}}</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">Suggested</td>
                            <td class="linetr">{{$singledetail->unit_cost1}}</td>
                            <td class="linetr">{{$singledetail->unit_cost2}}</td>
                            <td class="linetr">{{$singledetail->unit_cost3}}</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">Material</td>
                            <td class="linetr" colspan="3">{{@$material->product_name}}</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">Finishing</td>
                            <td class="linetr" colspan="3">{{implode(', ', getfinishingfromdetails($singledetail))}}</td>
                        </tr>
                        <tr>
                            <td class="linetr" style="font-weight: 800">Dimension</td>
                            <td class="linetr" >@if(@$singledetail->dimension){{implode(' X ',json_decode(@$singledetail->dimension))}}@endif</td>
                            <td class="linetr" style="font-weight: 800">Product</td>
                            <td class="linetr" >{{@$typeproduct->img_name}}</td>


                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
<script>
    const showButton = document.getElementById("showButton");
    if (showButton) {
        showButton.addEventListener("click", function () {
            const div = document.getElementById("maindevdelete");

            if (div.style.display === "none" || div.style.display === "") {
                div.style.display = "block";
                showButton.textContent = "Hide Delete Project";
            } else {
                div.style.display = "none";
                showButton.textContent = "Show Delete Project";
            }
        });
    }
</script>
@endif
