@extends('voyager::master')

@php($browse = new App\FinishingOption())
@can('browse', $browse)
    @section('page_header')
        <style>
            /*th{*/
            /*    position: fixed;*/
            /*}*/
            .voyager {
                height: 100vh !important;
            }

            input {
                width: 100% !important;
            }
        </style>
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Finishing Option
                </p>
                <a href="{{ url('admin/finishing-options/create') }}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create New Finishing Option</span>
                </a>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">


                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                    @foreach ($countries as $keycountry => $country)
                                        <li class="@if ($keycountry == 0) active @endif" style="margin-right: 10px;">
                                            <a data-toggle="tab" href="#country{{ $keycountry }}"
                                                style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{ $country->name }}<span
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">
                                                    ({{ @$total }})</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="tab-content">
                                    @foreach ($countries as $keycountry => $country)
                                        <div id="country{{ $keycountry }}"
                                            class="tab-pane @if ($keycountry == 0) active @endif fade in">
                                            <ul class="nav nav-tabs" id="myTab1"
                                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                                @foreach ($country->countrySourceFileType as $keyfiletype => $singlefiletype)
                                                    <li class="@if ($keyfiletype == 0) active @endif"
                                                        style="margin-right: 10px;">
                                                        <a data-toggle="tab"
                                                            href="#filetype{{ $keycountry }}22{{ $keyfiletype }}"
                                                            style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                            {{ $singlefiletype->machine->name }}<span
                                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">
                                                                ({{ @$total }})</span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <div class="tab-content">
                                                @foreach ($country->countrySourceFileType as $keyfiletype => $singlemachine)
                                                    <?php
                                                    $isMylar = in_array(Auth::user()->id, [43, 54, 17]) && in_array($singlemachine->machine->machine_inflow_name, ['colorwing', 'MylorMachine']);
                                                    $isColorWingDigital = $singlemachine->xml_machine_id == 29;
                                                    $isCwDigital = strcasecmp(trim((string) ($singlemachine->machine->name ?? '')), 'Cw - Digital') === 0;
                                                    $showStartup = !$isMylar || $isColorWingDigital || $isCwDigital;
                                                    $WidthPercentage = $isMylar ? '7%' : ($isColorWingDigital ? '5%' : '15%');
                                                    $colspan = $isMylar ? '11' : ($isColorWingDigital ? '14' : '7');
                                                    ?>

                                                    <div id="filetype{{ $keycountry }}22{{ $keyfiletype }}"
                                                        class="tab-pane @if ($keyfiletype == 0) active @endif fade in">

                                                        <table class="table table-hover data-table">
                                                            <thead>
                                                                <tr>
                                                                    <th width="{{ $WidthPercentage }}">Name</th>

                                                                    @if ($showStartup)
                                                                        <th width="{{ $WidthPercentage }}">Startup</th>
                                                                    @endif
                                                                    <th width="{{ $WidthPercentage }}">Unit</th>
                                                                    <th width="{{ $WidthPercentage }}">Sheet</th>
                                                                    <th width="{{ $WidthPercentage }}">Sqm</th>
                                                                    <th width="{{ $WidthPercentage }}">KG</th>
                                                                    @if ($isMylar || $isColorWingDigital)
                                                                        <th width="{{ $WidthPercentage }}">Click Price</th>
                                                                        <th width="{{ $WidthPercentage }}">Running Meter Price</th>
                                                                        {{--                                                                <th width="{{$WidthPercentage}}">StartUp Minutes</th> --}}
                                                                        {{--                                                                <th width="{{$WidthPercentage}}">Machine Price Per Minutes</th> --}}
                                                                        {{--                                                                <th width="{{$WidthPercentage}}">Running Meter Per Minutes</th> --}}
                                                                        {{--                                                                <th width="{{$WidthPercentage}}">Qty Per Minutes</th> --}}
                                                                    @endif
                                                                    <th width="10%">Action</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                {{--                                                                        @dd($singlefiletype->finishingattribute); --}}
                                                                @foreach ($singlemachine->finishingattribute as $attr_key => $inner_items)
                                                                    <tr>
                                                                        <td style="text-align: center;color: white;background-color: #221c1c;font-size: 20px;"
                                                                            colspan="{{ $colspan }}">
                                                                            {{ ucwords(str_replace('_', ' ', $attr_key)) }}</td>
                                                                    </tr>
                                                                    @foreach ($inner_items as $item)
                                                                        {{--                                                                                @dd($item) --}}
                                                                        <tr>
                                                                            <td>{{ @$item['name'] ?? @$item['product_name'] }}
                                                                            </td>
                                                                            @if ($showStartup)
                                                                                <td><input type="number" step="any"
                                                                                        data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                        style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                        data-id="{{ $item['id'] }}"
                                                                                        data-country_id="{{ $country->id }}"
                                                                                        data-type="@if ($attr_key == 'material') material @else finishes @endif"
                                                                                        value="{{ @$item->finish_price_all['startup_price'] }}"
                                                                                        class="startup"></td>
                                                                            @endif
                                                                            <td><input type="number" step="any"
                                                                                    style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                    data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                    id="{{ $item['id'] }}-unit"
                                                                                    data-id="{{ $item['id'] }}"
                                                                                    data-country_id="{{ $country->id }}"
                                                                                    data-type="@if ($attr_key == 'material') material @else finishes @endif"
                                                                                    value="{{ @$item->finish_price_all['unit_price'] }}"
                                                                                    class="unit @if ($selectOne) select-one @endif ">
                                                                            </td>
                                                                            <td><input type="number" step="any"
                                                                                    style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                    id="{{ $item['id'] }}-sheet"
                                                                                    data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                    data-id="{{ $item['id'] }}"
                                                                                    data-country_id="{{ $country->id }}"
                                                                                    value="{{ @$item->finish_price_all['sheet_price'] }}"
                                                                                    class="sheet @if ($selectOne) select-one @endif">
                                                                            </td>
                                                                            <td><input type="number" step="any"
                                                                                    style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                    id="{{ $item['id'] }}-sqm"
                                                                                    data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                    data-id="{{ $item['id'] }}"
                                                                                    data-country_id="{{ $country->id }}"
                                                                                    value="{{ @$item->finish_price_all['sqm_price'] }}"
                                                                                    class="sqm @if ($selectOne) select-one @endif">
                                                                            </td>
                                                                            <td><input type="number" step="any"
                                                                                    style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                    id="{{ $item['id'] }}-kg_price"
                                                                                    data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                    data-id="{{ $item['id'] }}"
                                                                                    data-country_id="{{ $country->id }}"
                                                                                    data-gsm="{{ @$item->gram }}"
                                                                                    value="{{ @$item->finish_price_all['kg_price'] }}"
                                                                                    class="@if ($attr_key == 'material') kg_material @endif kg_price @if ($selectOne) select-one @endif">
                                                                            </td>
                                                                            @if ($isMylar || $isColorWingDigital)
                                                                                <td><input type="number" step="any"
                                                                                        style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                        id="{{ $item['id'] }}-click_price"
                                                                                        data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                        data-id="{{ $item['id'] }}"
                                                                                        data-country_id="{{ $country->id }}"
                                                                                        data-gsm="{{ @$item->gram }}"
                                                                                        value="{{ @$item->finish_price_all['click_price'] }}"
                                                                                        class="click_price">
                                                                                </td>


                                                                                <td><input type="number" step="any"
                                                                                        style="background: @if ($country->id == 1) #ddeedd @elseif($country->id == 2) #fcdddd @elseif($country->id == 3) #dff3f9 @endif"
                                                                                        id="{{ $item['id'] }}-running_meter_price"
                                                                                        data-machine_id="{{ $singlemachine->xml_machine_id }}"
                                                                                        data-id="{{ $item['id'] }}"
                                                                                        data-country_id="{{ $country->id }}"
                                                                                        data-gsm="{{ @$item->gram }}"
                                                                                        value="{{ @$item->finish_price_all['running_meter_price'] }}"
                                                                                        class="running_meter_price">
                                                                                </td>
                                                                                {{--                                                                        <td><input type="number" step="any" --}}
                                                                                {{--                                                                                   style="background: @if ($country->id == 1) #ddeedd @elseif($country->id==2) #fcdddd @elseif($country->id==3) #dff3f9 @endif" --}}
                                                                                {{--                                                                                   id="{{$item["id"]}}-startup_hours" --}}
                                                                                {{--                                                                                   data-machine_id="{{$singlemachine->xml_machine_id}}" --}}
                                                                                {{--                                                                                   data-id="{{$item["id"]}}" --}}
                                                                                {{--                                                                                   data-country_id="{{$country->id}}" --}}
                                                                                {{--                                                                                   data-gsm="{{@$item->gram}}" --}}
                                                                                {{--                                                                                   value="{{@$item->finish_price_all['startup_hours']}}" --}}
                                                                                {{--                                                                                   class="startup_hours"> --}}
                                                                                {{--                                                                        </td> --}}
                                                                                {{--                                                                        <td><input type="number" step="any" --}}
                                                                                {{--                                                                                   style="background: @if ($country->id == 1) #ddeedd @elseif($country->id==2) #fcdddd @elseif($country->id==3) #dff3f9 @endif" --}}
                                                                                {{--                                                                                   id="{{$item["id"]}}-machine_price_per_hour" --}}
                                                                                {{--                                                                                   data-machine_id="{{$singlemachine->xml_machine_id}}" --}}
                                                                                {{--                                                                                   data-id="{{$item["id"]}}" --}}
                                                                                {{--                                                                                   data-country_id="{{$country->id}}" --}}
                                                                                {{--                                                                                   data-gsm="{{@$item->gram}}" --}}
                                                                                {{--                                                                                   value="{{@$item->finish_price_all['machine_price_per_hour']}}" --}}
                                                                                {{--                                                                                   class="machine_price_per_hour"> --}}
                                                                                {{--                                                                        </td> --}}
                                                                                {{--                                                                        <td><input type="number" step="any" --}}
                                                                                {{--                                                                                   style="background: @if ($country->id == 1) #ddeedd @elseif($country->id==2) #fcdddd @elseif($country->id==3) #dff3f9 @endif" --}}
                                                                                {{--                                                                                   id="{{$item["id"]}}-running_meter_per_hour" --}}
                                                                                {{--                                                                                   data-machine_id="{{$singlemachine->xml_machine_id}}" --}}
                                                                                {{--                                                                                   data-id="{{$item["id"]}}" --}}
                                                                                {{--                                                                                   data-country_id="{{$country->id}}" --}}
                                                                                {{--                                                                                   data-gsm="{{@$item->gram}}" --}}
                                                                                {{--                                                                                   value="{{@$item->finish_price_all['running_meter_per_hour']}}" --}}
                                                                                {{--                                                                                   class="running_meter_per_hour"> --}}
                                                                                {{--                                                                        </td> --}}
                                                                                {{--                                                                        <td><input type="number" step="any" --}}
                                                                                {{--                                                                                   style="background: @if ($country->id == 1) #ddeedd @elseif($country->id==2) #fcdddd @elseif($country->id==3) #dff3f9 @endif" --}}
                                                                                {{--                                                                                   id="{{$item["id"]}}-qty_per_hour" --}}
                                                                                {{--                                                                                   data-machine_id="{{$singlemachine->xml_machine_id}}" --}}
                                                                                {{--                                                                                   data-id="{{$item["id"]}}" --}}
                                                                                {{--                                                                                   data-country_id="{{$country->id}}" --}}
                                                                                {{--                                                                                   data-gsm="{{@$item->gram}}" --}}
                                                                                {{--                                                                                   value="{{@$item->finish_price_all['qty_per_hour']}}" --}}
                                                                                {{--                                                                                   class="qty_per_hour"> --}}
                                                                                {{--                                                                        </td> --}}
                                                                            @endif
                                                                            <td>
                                                                                <button class="saveBtn btn btn-success"
                                                                                    style="display:none;">Save
                                                                                </button>
                                                                            </td>

                                                                        </tr>
                                                                    @endforeach
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        //         $(document).ready(function () {
        //             $('.data-table').DataTable({
        //                 "order": false,
        //                 "pageLength": 25
        // //                "order": [[ 3, "desc" ]]
        //             });
        //         });
        $(document).on('keyup', 'input', function(e) {
            var closestRow = $(this).closest('tr');
            var saveButton = closestRow.find('.saveBtn');
            saveButton.show();

            if (e.target.classList.contains("select-one")) {
                const TR = e.target.closest("tr")
                const allInputs = TR.querySelectorAll(".select-one")
                allInputs.forEach(function(input) {
                    if (input.id !== e.target.id) {
                        input.value = 0
                    }
                })
            }
        });


        $(document).on('click', '.saveBtn', function() {
            var startup_price = $(this).closest('tr').find('.startup')?.val();
            var machine_id = $(this).closest('tr').find('.unit').attr('data-machine_id');
            // alert(machine_id);
            var unit_price = $(this).closest('tr').find('.unit').val();
            var sheet_price = $(this).closest('tr').find('.sheet').val();
            var sqm_price = $(this).closest('tr').find('.sqm').val();
            var kg_price = $(this).closest('tr').find('.kg_price').val();
            var id = $(this).closest('tr').find('.unit').attr('data-id');
            var country_id = $(this).closest('tr').find('.unit').attr('data-country_id');
            var type = $(this).closest('tr').find('.unit').attr('data-type');
            // alert(id);
            // alert(country_id);
            // alert(type);
            // alert(type);
            var startup_hours = $(this).closest('tr').find('.startup_hours')?.val();
            var machine_price_per_hour = $(this).closest('tr').find('.machine_price_per_hour')?.val();
            var running_meter_per_hour = $(this).closest('tr').find('.running_meter_per_hour')?.val();
            var qty_per_hour = $(this).closest('tr').find('.qty_per_hour')?.val();
            var click_price = $(this).closest('tr').find('.click_price').val();
            var running_meter_price = $(this).closest('tr').find('.running_meter_price').val();
            var thiss = $(this);
            var postData = {
                id: id,
                csrf: csrfToken,
                startup_price: startup_price,
                unit_price: unit_price,
                sheet_price: sheet_price,
                sqm_price: sqm_price,
                country_id: country_id,
                type: type,
                kg_price: kg_price,
                machine_id: machine_id,
                startup_hours: startup_hours,
                machine_price_per_hour: machine_price_per_hour,
                running_meter_per_hour: running_meter_per_hour,
                qty_per_hour: qty_per_hour,
                click_price: click_price,
                running_meter_price: running_meter_price,
                // Other data if needed
            }
            console.log(postData);
            post_url(postData, thiss);

        });

        function post_url(postData, thiss) {
            $.ajax({
                url: '/admin/update-finishes-value',
                type: 'POST',
                data: postData,
                success: function(response) {
                    var closestRow = thiss.closest('tr');
                    var saveButton = closestRow.find('.saveBtn');
                    saveButton.hide();
                },
                error: function(xhr, status, error) {
                    console.error(error);
                }
            });

        }

        // $(document).on("keyup change", ".kg_material", function (e) {
        //     const kgMaterial = e.target;
        //     const startUpInput = kgMaterial.closest("tr").querySelector(".startup");
        //     const kgPrice = parseFloat(kgMaterial.value)
        //     const gsm = parseFloat(kgMaterial.getAttribute('data-gsm'))
        //     const sheets = 200;
        //     const sqm = 0.4;
        //     startUpInput.value = ((((sheets * sqm) / 1000) * gsm) * kgPrice).toFixed(3);
        //     console.log("gsm",gsm)
        // })
    </script>
