<div class="sinalite_remove_sku">
    <div class="MuiBox-root css-1opm0co"
         style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: #a5e1ff;border-radius: 26px">
        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
            <h5 style="font-size: 20px" class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                Project Details</h5></div>
    </div>

    <div>

        <div class="col-md-12">
            <div class="row">

                <div class="col-md-6 col-xs-6 col-sm-6">
                    <label>Select Service</label>
                    <select class="form-control shipping_service_select" required name="ups_service[]">
                        <option value="">Please Select</option>

                        @foreach(@$ups_shipment_services as $service)
                            <option value="{{@$service->id}}" data-time2="{{@$service->time2}}"
                                data-browse="{{@$service->time}}" data-name="{{@$service->service}}"
                                >{{@$service->service}}
                                {{-- ({{$service->time}}) --}}
                            </option>
                        @endforeach
                    </select>

                </div>
                <div class="col-md-6 col-xs-6 col-sm-6">
                    <label>Turnaround Time</label>
                    <input type="text" class="form-control turnaroundtime " readonly value="{{@$order_detail->time}}"
                           required name="time[]">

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
                    <input type="number" min="1" max="350" class="form-control no_of_sku" value="1" required name="no_of_sku[]">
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

                                @for($i = 1; $i <= 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <label class="tier-label" data-number="{{$i}}">Tier {{$i}}</label>
                                    </div>
                                @endfor
                            </div>
                        </div>

                    </th>

                </tr>

                </thead>
                <tbody class="appendsku">
                <tr>
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-6 col-xs-6 col-sm-6">
                                    <input type="text" class="form-control sku_name" required name="sku_name[][]"
                                           placeholder="Sku Name">
                                </div>
                                @for($i = 1; $i <= 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" min="1" value="1" class="form-control sku_qty{{$i}} tiers"  data-number="{{$i}}" required placeholder="Tier {{$i}}">
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>
                </tbody>
                <tr>
                    <td>
                        <div class="col-md-12">
                            <div class="row">

                                <div class="col-md-4 col-xs-4 col-sm-4">
                                </div>
                                <div class="col-md-2 col-xs-2 col-sm-2" style="font-size: 20px">
                                    Total Qty
                                </div>
                                @for($i = 1; $i <= 3; $i++)
                                    <div class="col-md-2 col-xs-2 col-sm-2">
                                        <input type="number" min="1" value="1"  class="form-control total_sku{{$i}} total_sku_a"  data-number="{{$i}}" placeholder="Tier {{$i}}">
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </td>
                </tr>


            </table>
        </div>


    </div>
</div>
