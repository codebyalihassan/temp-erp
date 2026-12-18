@php
    use Illuminate\Support\Str;
    if (!@$mainurl || @$mainurl == 0) {
        $currentUrl = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
        $compareString = 'us-customer-order-latests';
        if (strpos($currentUrl, $compareString) !== false) {
            $mainurl = 1;
        } else {
        }
    }
    //   $enable=0;
    //if((strpos($currentUrl,'edit') !== false) || strpos($currentUrl, 'create') !== false){
    //    $enable=1;
    //}
@endphp
<style>
    label {
        font-size: 17px;
    }

    .showtick {
        margin-top: -80px;
        margin-left: 35px;
    }

    .showticklabel {
        margin-top: -80px;
        margin-left: 35px;
    }

    .green-color {
        color: green;
        font-weight: 700 !important;
    }

    .red-color {
        color: red;
        font-weight: 700 !important;
    }

    .parentdivmain {
        text-align: justify !important;
    }
</style>
@if (checkUserRoles('developer'))
    <style>
        input[type="checkbox"]:checked {
            background-color: red;
            /* green */
            border-color: red;
        }
    </style>
@endif
@include('vendor.voyager.customJs-query-finishes')
{{-- <div class="MuiBox-root css-1opm0co hide-on-collapse" --}}
{{--     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);"> --}}
{{--    <div class="MuiBox-root css-70qvj9" style="height: 50px;"> --}}
{{--        <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root"> --}}
{{--            Product Material & Finishing Details</h5></div> --}}
{{-- </div> --}}
<div class="col-md-12" style="margin-bottom: 20px">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Product Material &
        Finishing Details</h3>
</div>

@php
    $selectedFinishesName = $selectedFinishesIds = [];
    if (@$order_detail) {
        $tearNotchFinishingAttribute = \App\FinishingAttribute::with('options')->where('name', 'Tear Notch')->first();
        $tearNotchOptions = $tearNotchFinishingAttribute->options->pluck('name')->toArray();
        moveYesToIndexOne($tearNotchOptions);

        $hangHoleFinishingAttribute = \App\FinishingAttribute::with('options')->where('name', 'Hang Hole')->first();
        $hangHoleOptions = $hangHoleFinishingAttribute->options->pluck('name')->toArray();
        $hangHoleOptions = array_filter($hangHoleOptions, function ($value) {
            return strpos(strtolower($value), 'yes') !== false || strpos(strtolower($value), 'no') !== false;
        });
        moveYesToIndexOne($hangHoleOptions);

        $first = $order_detail->first && $order_detail->first != 'null' ? json_decode($order_detail->first) : [];
        $glass = $order_detail->glass && $order_detail->glass != 'null' ? json_decode($order_detail->glass) : [];
        $pasting =
            $order_detail->pasting && $order_detail->pasting != 'null' ? json_decode($order_detail->pasting) : [];
        $cut = $order_detail->cut && $order_detail->cut != 'null' ? json_decode($order_detail->cut) : [];
        $bossing =
            $order_detail->bossing && $order_detail->bossing != 'null' ? json_decode($order_detail->bossing) : [];
        //        dd($cut,$bossing);
        $newarray = [];
        foreach ($glass as $data) {
            $parts = explode(' + ', $data);
            $newarray = array_merge($newarray, $parts);
        }
        $glass = $newarray;
        //        dd($glass);
        $extra_finishes =
            $order_detail->extra_finishes && $order_detail->extra_finishes != 'null'
                ? json_decode($order_detail->extra_finishes)
                : [];
        $zipper = $order_detail->zipper ? [$order_detail->zipper] : [];
        $tearNotch = $order_detail->tear_notch
            ? [$tearNotchOptions[$order_detail->tear_notch]]
            : [$tearNotchOptions[0]];
        $hangHole = $order_detail->hanghole ? [$hangHoleOptions[$order_detail->hanghole]] : [$hangHoleOptions[0]];
        //        dd($hangHole,$order_detail->hanghole,$hangHoleOptions);
        $hangHoleValue = $order_detail->hanghole ? [$order_detail->hole] : [];

        $selectedFinishesName = array_merge(
            $first,
            $glass,
            $extra_finishes,
            $zipper,
            $tearNotch,
            $hangHole,
            $hangHoleValue,
            $pasting,
            $cut,
            $bossing,
        );
        $__query_ = DB::table('us_customer_order_latests')->where('id', $order_detail->us_customer_order_id)->first();
        if ($__query_ && $__query_->status_order > 3) {
            $selectedFinishesIds = @$order_detail->previous_finishes
                ? json_decode($order_detail->previous_finishes)
                : [];
        }

        $lastVersion = @$order_detail->versions && $order_detail->versions->last() ? $order_detail->versions->last() : null;
    }

    if(!@$order_taking){
        $order_taking = @$order_detail->main;
    }

    $material4 = $material10 = $material;
    $selectedIDS = @$selectedFinishes ? array_keys($selectedFinishes) : [];
    if ($selectedIDS && isset($selectedFinishesName) && is_array($selectedFinishesName)) {
        $savedFinishNames = DB::table('finishing_options')->whereIn('id', $selectedIDS)->pluck('name')->all();
        $selectedFinishesName = array_values(array_unique(array_merge($selectedFinishesName, $savedFinishNames)));
    }
    $requestURL = $_SERVER['REQUEST_URI'];
    $calculationView = strpos($requestURL, 'calculate_price') !== false;
    $editView = strpos($requestURL, 'edit') !== false;
    $isMaterialChanged =
        $calculationView &&
        @$order_detail &&
        @$order_detail->changed_material &&
        is_array($order_detail->changed_material) &&
        array_key_exists('is_changed', $order_detail->changed_material) &&
        $order_detail->changed_material['is_changed'];

@endphp

<div class="col-md-12 hide-on-collapse">
    <div class="row">



        @if ($material->count())
            <div class="col-md-12 col-xs-12 col-sm-12">
                <div class="form-group" style="display: flex">
                    <div>
                        <h4
                            style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                            Materials:</h4>
                    </div>
                    <select
                        class="form-control @if (@$enable) select2 @endif board_id materialDropdown"
                        @if (!@$enable) @else id="materialDropdown" @endif required name="board_id[]"
                        style="margin-left: 10px; @if ($isMaterialChanged) color: green; @endif">
                        @if (@$enable || !@$order_detail)
                            <option value="">Select Option</option>
                        @endif
                        @foreach ($material as $rec)
                            @if (!@$enable && @$order_detail)
                                @if (@$order_detail->board_id == $rec->id)
                                    <option>{{ $rec->product_name }}</option>
                                @endif
                            @else
                                @if ($subcategory->id == 161)
                                    @if (in_array($rec->id, [178, 179, 180, 181]) && ((int) ($rec->active ?? 1) === 1 || @$order_detail->board_id == $rec->id))
                                        <option value="{{ $rec->id }}"
                                            data-carrugated="{{ (int) ($rec->carrugated ?? 0) === 1 ? 1 : 0 }}"
                                            @if (@$order_detail->board_id == $rec->id) selected @endif>{{ $rec->product_name }}
                                        </option>
                                    @endif
                                @else
                                    @if (!in_array($rec->id, [178, 179, 180, 181]) && ((int) ($rec->active ?? 1) === 1 || @$order_detail->board_id == $rec->id))
                                        <option value="{{ $rec->id }}"
                                            data-carrugated="{{ (int) ($rec->carrugated ?? 0) === 1 ? 1 : 0 }}"
                                            @if (@$order_detail->board_id == $rec->id) selected @endif>{{ $rec->product_name }}
                                        </option>
                                    @endif
                                @endif
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>
            @if ($isMaterialChanged)
                <div class="col-md-12 col-xs-12 col-sm-12">
                    <div class="form-group" style="display: flex">
                        <div>
                            <h4
                                style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                Previous Selected:</h4>
                        </div>
                        <select class="form-control" readonly style="color: red;margin-left: 10px">
                            <option>{{ $order_detail->changed_material['name'] }}</option>

                        </select>
                    </div>
                </div>
            @endif
        @endif
        @if ($type == 3)

            <div class="row">
                <div class="col-md-12" style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                    @php
                        $label_types = App\LabelType::all();
                    @endphp
                    @foreach ($label_types as $label_key => $dt)
                        @if ($dt->id == 2 || $subcategory->id != 161)
                            <div class="main_cat">
                                <img class="labelmaintype" data-id="{{ $dt->id }}"
                                    style="width: 150px;height: 150px;border: 1px solid black;border-radius: 20px;"
                                    src="https://erp.print247.us/storage/{{ $dt->image }}">
                                <p class="showtick @if ($subcategory->id != 161) @if (@$order_detail) @if (@$order_detail->label_type == $dt->id) @else hidden @endif
@else
@if ($label_key == 0) @else hidden @endif @endif @endif "
                                    style="font-size: 20px;color:green !important;">✔</p>
                            </div>
                        @endif
                    @endforeach
                </div>
                <input type="hidden"
                    @if (@$order_detail->label_type) value="{{ @$order_detail->label_type }}"
                       @else value="1" @endif
                    class="label_type" name="label_type[]">

            </div>


            <div class="row" style="margin-top: 30px">

                @if ($subcategory->id != 161)
                    <div class="col-md-12 col-xs-12 col-sm-12 ">
                        <div class="form-group roll  @if (@$order_detail) @if (@$order_detail->label_type == 1) @else hidden @endif
@else
@endif"
                            style="display: flex">
                            <div>
                                <h4
                                    style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    Direction:</h4>
                            </div>
                            <div>
                                <div class="col-md-12"
                                    style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                                    <h2>Outside</h2>
                                    <div style="display: flex">
                                        @php
                                            $label_types = App\QueryDirection::all();
                                        @endphp
                                        @foreach ($label_types as $label_key => $dt)
                                            @if ($label_key == 4)
                                    </div>

                                </div>
                                <div class="col-md-12"
                                    style="/* margin-left: auto; */justify-content: center;display: flex;gap: 12px;">
                                    <h2>Inside</h2>
                                    <div style="display: flex">

                @endif
                <div class="main_cat">
                    <img class="labeldirectionimg" data-name="{{ $dt->value }}"
                        style="width: 130px;height: 130px;border: 1px solid black;border-radius: 20px;"
                        src="https://erp.print247.us/storage/{{ $dt->img }}">
                    <p class="showticklabel  @if (@$order_detail) @if ($order_detail->direction == $dt->id || $order_detail->direction == $dt->value) @else hidden @endif
@else
@if ($label_key == 2) @else hidden @endif @endif"
                        style="font-size: 20px;color:green !important;">✔</p>
                </div>
        @endforeach
        <input type="hidden"
            @if (@$order_detail->direction) value="{{ @$order_detail->direction }}"
                                               @else value="Right Side First" @endif
            name="direction[][]" class="direction">
    </div>
</div>
</div>
</div>
<div class="form-group roll @if (@$order_detail) @if (@$order_detail->label_type == 1) @else hidden @endif
@else
@endif"
    style="display: flex;margin-top: 20px">
    <div>
        <h4
            style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
            Core Dia:</h4>
    </div>
    {{--                    <select class="form-control core_dia" id="" style="margin-left: 10px" name="core_dia[][]" required> --}}
    <select class="form-control core_dia" id="" style="margin-left: 10px" name="core_dia[][]">
        <option value="">Select Option</option>
        <option value="1" @if (@$order_detail->core_dia == '1') selected @endif>1</option>
        <option value="3" @if (@$order_detail->core_dia == '3') selected @endif>3</option>

    </select>
</div>
<div class="form-group roll @if (@$order_detail) @if (@$order_detail->label_type == 1) @else hidden @endif
@else
@endif"
    style="display: flex;margin-top: 20px">
    <div>
        <h4
            style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
            No of label per roll:</h4>
    </div>
    <input type="number" value="{{ @$order_detail->no_of_label_per_roll }}" name="no_of_label_per_roll[]"
        class="no_of_label_per_roll form-control">
</div>
<div class="form-group roll @if (@$order_detail) @if (@$order_detail->label_type == 1) @else hidden @endif
@else
@endif"
    style="display: flex;margin-top: 20px">
    <div>
        <h4
            style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
            Maximum Rol Dia:</h4>
    </div>
    <input type="number" value="{{ @$order_detail->maximum_roll_dia }}" name="maximum_roll_dia[]"
        class="maximum_roll_dia form-control">
</div>
</div>
@endif
@endif
@php
    $current_url = $_SERVER['REQUEST_URI'];
    if (@$order_detail->all_finishing) {
        $__finishes = @$order_detail->all_finishing;
        $checkactive = $__finishes
            ? (is_array($__finishes)
                ? transformArrayToKeyValue($__finishes, 'status')
                : $__finishes->pluck('status', 'finishing_id')->toArray())
            : [];
    }
    $changed_finishings = @$order_detail->finishes_changed;
    if (is_object($changed_finishings)) {
        $changed_finishings = get_object_vars($changed_finishings);
    }
    if (strpos($current_url, 'calculate_price') !== false) {
        $addFinishes = @$changed_finishings['add'] ?? [];
        $removeFinishes = @$changed_finishings['remove'] ?? [];
    } else {
        $addFinishes = $removeFinishes = [];
    }
@endphp
@if(!array_key_exists('Extra Finishes', $finishes) || @$subcategory->id != 47)
    <input type="hidden" name="blister_count[]" value="0">
@endif
@if(!array_key_exists('Extra Finishes', $finishes) || @$subcategory->id != 166)
    <input type="hidden" name="mold_count[]" value="0">
@endif
@foreach ($finishes as $key => $options)



    @php
        $activeFinishCount = $options->where('status_active', 1)->count();
        if ($activeFinishCount == 0) {
            $inActiveFinishNames = $options->where('status_active', 0)->pluck('name')->toArray();
            $haveInActiveFinishes = !empty(array_intersect($inActiveFinishNames, $selectedFinishesName));
            if (!$haveInActiveFinishes) {
                continue;
            }
        }
        // ddWithUserId([43,10],$selectedFinishesName,$selectedFinishesIds,!(strpos($current_url, 'projects') !== false && strpos($current_url, 'create/rfq') !== false));
    @endphp

    <div class="col-md-6 col-xs-6 col-sm-6">
        <div class="form-group">
            <div style="display: flex">
                <h4
                    style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                    {{ $key }}
                    :</h4>
                <div class="row parentdivmain {{ str_replace([' ', "'"], '', $key) }} @if ($key == 'Hang Hole') hangholeyes @endif "
                    style="display: block; margin-left: 15px">

                    @if (!(strpos($current_url, 'projects') !== false && strpos($current_url, 'create/rfq') !== false))

                    @foreach ($options as $single)
                            @if ($single->id == 239)
                                <div class="checkbox parentdiv" style="display: flex">
                                    <label>
                                        @if ($single->input == 1)
                                            <?php $inputValue = \App\QueryDetailFinishing::where('query_detail_id', @$order_detail->id)
                                                ->where('finishing_id', $single->id)
                                                ->first();

                                                $selectedSpoutSize = $selectedFinishes[$single->id] ?? @$inputValue->value;

                                                ?>
                                        @endif
                                        <input
                                            class="{{ $single->attribute->class_name }} {{ $selectType }} finish-{{ $single->id }}  all_finishing {{ $single->class_name }} {{ $single->show_type }} @if ($single->input == 1 || in_array($single->id, [4, 24, 57, 108])) inputshow @endif  child spout-mylor-checkbox"
                                            type="checkbox" {{--                                                    @if (in_array($single->id, $selectedIDS) || in_array($single->name, $selectedFinishesName)) checked --}} {{--                                                    @endif   @if (in_array($single->id, $selectedIDS) || in_array($single->old_name, $selectedFinishesName)) checked --}}
                                            {{--                                                    @endif --}} @if (in_array($single->name, $selectedFinishesName)) checked @endif
                                            @if (in_array($single->old_name, $selectedFinishesName)) checked @endif
                                            @if (in_array($single->id, $selectedFinishesIds)) checked @endif
                                            @if (@$order_detail) @else {{ $inputAttributes }} @endif
                                            name="all_finishing[]" value="{{ $single->name }}">{{ $single->name }}
                                    </label>
                                    <select class="form-control spout-mylor"
                                        style=" width: 50%; margin-left: 10px; margin-top: -7px; ">
                                        <option value="">Please Select</option>
                                        @foreach (mylarSpotOptions() as $size)
                                            <option @if ($selectedSpoutSize == $size) selected @endif
                                                value="{{ $size }}">{{ $size }}</option>
                                        @endforeach
                                        @if(!empty($selectedSpoutSize) && !in_array($selectedSpoutSize, mylarSpotOptions()))
                                            <option value="{{ $selectedSpoutSize }}" selected>{{ $selectedSpoutSize }}</option>
                                        @endif
                                        <input style="display: none !important;"
                                            @if ($single->class_name == 'mgnetic_closure') type="number"
                                                               min="1" max="3" @endif
                                            class="form-control input_new  {{ $single->class_name }} @if (
                                                $inputAttributes == 'checked' ||
                                                    in_array(@$finishoption->id, $selectedIDS) ||
                                                    in_array(@$finishoption->name, $selectedFinishesName)) show @else hide @endif  "
                                            value="{{ @$selectedFinishes[$single->id] ?? @$inputValue->value }}">
                                    </select>
                                </div>
                            @else
                                @php
                                    $add = in_array($single->name, $addFinishes);
                                    $remove = in_array($single->name, $removeFinishes);
                                    $colorStyle = $add ? 'green-color' : ($remove ? 'red-color' : '');
                                @endphp

                                @if (in_array($single->name, $selectedFinishesName) ||
                                        in_array($single->old_name, $selectedFinishesName) ||
                                        $single->status_active == 1)
                                    @php
                                        $selectType = @$optionsSelectType[$single->id] ?? null;
                                        $inputAttributes = in_array($selectType, ['selected', 'permanent_selected'])
                                            ? 'checked'
                                            : '';
                                        $parentChecked =
                                            in_array($single->name, $selectedFinishesName) || (auth()->user()->id==43 && (in_array($single->finish_name_old, $selectedFinishesName))) ||  (auth()->user()->id==43 && (in_array($single->display_name, $selectedFinishesName))) ||
                                            in_array($single->old_name, $selectedFinishesName);
                                    @endphp

                                    <div class="checkbox parentdiv">
                                        <label class="{{ $colorStyle }}"
                                            @if ($colorStyle != '') style="font-weight: 500" @endif>
                                            <input
                                                class="{{ $single->attribute->class_name }} {{ $selectType }} finish-{{ $single->id }} all_finishing {{ $single->class_name }} {{ $single->show_type }} @if ($single->input == 1 || in_array($single->id, [4, 24, 57, 108])) inputshow @endif  child  @if ($single->status_active == 0) in-active @endif"
                                                data-default-selected-child-id="{{ $single->default_child_id }}"
                                                type="checkbox" @if ($parentChecked) checked @endif
                                                @if (auth()->user()->id==43 && (in_array($single->display_name, $selectedFinishesName))) checked @endif

                                                @if (@$order_detail) @else
                                                                {{ $inputAttributes }} @endif
                                                name="all_finishing[]"
                                                value="{{ $single->name }}">{{ $single->name }}
                                        </label>
                                        @if ($single->status_active == 0)
                                            @if (checkUserRoles('admin'))
                                                <span class="checkenable" style="font-size: 15px"><select
                                                        name="select[{{ $order_detail->id }}][{{ $single->id }}]">
                                                        <option value="2"
                                                            @if (@$checkactive[$single->id] == 0) selected @endif>Disable
                                                        </option>
                                                        <option @if (@$checkactive[$single->id] == 1) selected @endif
                                                            value="1">Enable</option>
                                                    </select></span>
                                            @else
                                                <span class="checkenable"
                                                    style="font-size: 15px;color: red;">Disabled</span>
                                            @endif
                                        @endif

                                        @if (@$single->subdetail)

                                            @php($childFinishingNames = $single->subdetail->pluck('old_name')->toArray())
                                            @php($childExist = !empty(array_intersect($childFinishingNames, $selectedFinishesName)))
                                            <div class="children parentdivmain2 "
                                                style="display:  @if (in_array($single->name, $selectedFinishesName) || (auth()->user()->id==43 && (in_array($single->finish_name_old, $selectedFinishesName))) || (auth()->user()->id==43 && (in_array($single->display_name, $selectedFinishesName)))) flex @else none @endif ;margin-left: 20px;flex-direction: column;justify-content: flex-start; ">
                                                @foreach ($single->subdetail as $keynew => $finishoption)
                                                    <label><input value="{{ @$finishoption->name }}"
                                                            name="all_finishing[]"
                                                            class="extra_finishes radiocheckbox2 finish-{{ $finishoption->id }} all_finishing"
                                                            type="checkbox"
                                                            @if (
                                                                $parentChecked &&
                                                                    (in_array($finishoption->id, $selectedIDS) || in_array(@$finishoption->name, $selectedFinishesName))
)) checked
                                                                    @else @endif>{{ $finishoption->display_name ?? $finishoption->name }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if ($single->input == 1)
                                            <?php $inputValue = \App\QueryDetailFinishing::where('query_detail_id', @$order_detail->id)
                                                ->where('finishing_id', $single->id)
                                                ->value('value'); ?>

                                            <input
                                                @if ($single->class_name == 'mgnetic_closure') type="number"
                                                            min="1" max="3" @else type="text" @endif
                                                class="form-control input_new {{ $single->class }} @if (
                                                    $inputAttributes == 'checked' ||
                                                        in_array(@$finishoption->id, $selectedIDS) ||
                                                        in_array(@$single->id, $selectedIDS) ||
                                                        in_array(@$finishoption->name, $selectedFinishesName)) show @else hide @endif  "
                                                value="{{ @$selectedFinishes[$single->id] ?? @$inputValue }}">
                                        @endif
                                        @if (in_array($single->id, [4, 24, 57, 108]))
                                            <input type="number"
                                                class="form-control  input_new form-control-sm box-panton_color color   @if (in_array($single->id, $selectedIDS) ||
                                                        in_array($single->name, $selectedFinishesName) ||
                                                        $inputAttributes == 'checked') show @else hide @endif"
                                                value="{{ @$order_detail->color }}" name="color[][]">
                                        @endif
                                    </div>
                                @endif
                            @endif
                        @endforeach
                        @include('vendor.voyager.us_customer_order_leatest.query.blister_count')

                        @if ($key == "Add On's" && @$order_detail->previous_order_ref != null)
                            <div class="checkbox parentdiv previous-order-finish"
                                onclick="window.open('/admin/portal-complete-orders/pdf/{{ @$order_detail->previous_order_ref }}?ref=1', '_blank')"
                                style="cursor:pointer;">
                                <label>
                                    <input class="extra_finishes all_finishing child" value="" type="checkbox"
                                        checked>
                                    Color Same as Previous: {{ @$order_detail->previous_order_ref }}
                                </label>
                            </div>
                        @endif
                    @else

                    @foreach ($options as $single)
                            @if ($single->id == 239)
                                <div class="checkbox parentdiv" style="display: flex">


                                    @if ($single->input == 1)
                                        <?php $inputValue = \App\QueryDetailFinishing::where('query_detail_id', @$order_detail->id)
                                            ->where('finishing_id', $single->id)
                                            ->first();

                                            $selectedSpoutSize = $selectedFinishes[$single->id] ?? @$inputValue->value;

                                            ?>
                                    @endif

                                    <label>
                                        <input
                                            class="{{ $single->attribute->class_name }} {{ $selectType }} finish-{{ $single->id }}  all_finishing {{ $single->class_name }} {{ $single->show_type }} @if ($single->input == 1 || in_array($single->id, [4, 24, 57, 108])) inputshow @endif  child spout-mylor-checkbox"
                                            type="checkbox" {{--                                                    @if (in_array($single->id, $selectedIDS) || in_array($single->name, $selectedFinishesName)) checked --}} {{--                                                    @endif   @if (in_array($single->id, $selectedIDS) || in_array($single->old_name, $selectedFinishesName)) checked --}}
                                            {{--                                                    @endif --}} @if (in_array($single->name, $selectedFinishesName)) checked @endif
                                            @if (in_array($single->old_name, $selectedFinishesName)) checked @endif
                                            @if (in_array($single->id, $selectedFinishesIds)) checked @endif
                                            @if (@$order_detail) @else {{ $inputAttributes }} @endif
                                            name="all_finishing[]" data-thisinputval="{{ $inputValue }}"
                                            value="{{ $single->name }}">{{ $single->name }}
                                    </label>
                                    <select class="form-control spout-mylor"
                                        style=" width: 50%; margin-left: 10px; margin-top: -7px; ">
                                        <option value="">Please Select</option>
                                        @foreach (mylarSpotOptions() as $size)
                                            <option @if ($selectedSpoutSize == $size) selected @endif
                                                value="{{ $size }}">{{ $size }}</option>
                                        @endforeach
                                        @if(!empty($selectedSpoutSize) && !in_array($selectedSpoutSize, mylarSpotOptions()))
                                            <option value="{{ $selectedSpoutSize }}" selected>{{ $selectedSpoutSize }}</option>
                                        @endif
                                    </select>
                                    <input style="display: none !important;"
                                            @if ($single->class_name == 'mgnetic_closure') type="number"
                                                             min="1" max="3" @endif
                                            class="form-control input_new  {{ $single->class_name }} @if (
                                                $inputAttributes == 'checked' ||
                                                    in_array($single->id, $selectedIDS) ||
                                                    in_array($single->name, $selectedFinishesName)) show @else hide @endif  "
                                            value="{{ @$selectedFinishes[$single->id] ?? @$inputValue->value }}">
                                </div>
                            @else
                                @php($selectType = @$optionsSelectType[$single->id] ?? null)
                                @php($inputAttributes = in_array($selectType, ['selected', 'permanent_selected']) ? 'checked' : '')
                                <div class="checkbox parentdiv"
                                    @if ($single->status_active == 0) style="display: none" @endif>
                                    <label>
                                        <input
                                        data-default-selected-child-id="{{ $single->default_child_id }}"
                                            class="{{ $single->attribute->class_name }} {{ $selectType }} finish-{{ $single->id }}  all_finishing {{ $single->class_name }} {{ $single->show_type }} @if ($single->input == 1 || in_array($single->id, [4, 24, 57, 108])) inputshow @endif  child"
                                            type="checkbox" {{--                                                    @if (in_array($single->id, $selectedIDS) || in_array($single->name, $selectedFinishesName)) checked --}} {{--                                                    @endif   @if (in_array($single->id, $selectedIDS) || in_array($single->old_name, $selectedFinishesName)) checked --}}
                                            {{--                                                    @endif --}} @if (in_array($single->name, $selectedFinishesName)) checked @endif
                                            @if (in_array($single->old_name, $selectedFinishesName)) checked @endif
                                            @if (in_array($single->id, $selectedFinishesIds)) checked @endif
                                            @if (@$order_detail) @else {{ $inputAttributes }} @endif
                                            name="all_finishing[]" value="{{ $single->name }}">{{ $single->name }}
                                    </label>

                                    @if (@$single->subdetail)
                                        @php($childFinishingNames = $single->subdetail->pluck('old_name')->toArray())
                                        @php($childExist = !empty(array_intersect($childFinishingNames, $selectedFinishesName)))
                                        <div class="children parentdivmain2 "
                                            style="display:  @if (in_array($single->name, $selectedFinishesName)) flex @else none @endif ;margin-left: 20px;flex-direction: column;justify-content: flex-start; ">
                                            @foreach ($single->subdetail as $keynew => $finishoption)
                                                <label><input value="{{ @$finishoption->name }}"
                                                        name="all_finishing[]"
                                                        class="extra_finishes radiocheckbox2 all_finishing finish-{{ $finishoption->id }}"
                                                        type="checkbox"
                                                        @if (in_array($finishoption->id, $selectedIDS) ||
                                                                in_array(@$finishoption->name, $selectedFinishesName) ||

                                                                in_array(@$finishoption->id, $selectedFinishesIds)) checked @endif>{{ @$finishoption->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($single->input == 1)
                                        @php(
    $inputValue = \App\QueryDetailFinishing::where('query_detail_id', @$order_detail->id)->where('finishing_id', $single->id)->first('value')
)
                                        <input
                                            @if ($single->class_name == 'mgnetic_closure') type="number"
                                                        min="1" max="3" @endif
                                            class="form-control input_new  {{ $single->class_name }} @if (
                                                $inputAttributes == 'checked' ||
                                                    in_array(@$finishoption->id, $selectedIDS) ||
                                                    in_array(@$finishoption->name, $selectedFinishesName) ||
                                                    $inputValue) show @else hide @endif  "
                                            value="{{ @$selectedFinishes[$single->id] ?? @$inputValue->value }}">
                                    @endif
                                    {{--                                            @dd($selectedIDS) --}}
                                    @if (in_array($single->id, [4, 24, 57, 108]))
                                        <input type="number"
                                            class="form-control  form-control-sm box-panton_color color  input_new @if (in_array($single->id, $selectedIDS) ||
                                                    in_array($single->name, $selectedFinishesName) ||
                                                    $inputAttributes == 'checked') show @else hide @endif"
                                            value="{{ @$order_detail->color }}" name="color[][]">
                                    @endif
                                </div>
                            @endif
                        @endforeach
                        @include('vendor.voyager.us_customer_order_leatest.query.blister_count')
                        @if ($key == "Add On's" && @$order_detail->previous_order_ref != null)
                            <div class="checkbox parentdiv previous-order-finish"
                                onclick="window.open('/admin/portal-complete-orders/pdf/{{ @$order_detail->previous_order_ref }}?ref=1', '_blank')"
                                style="cursor:pointer;">
                                <label>
                                    <input class="extra_finishes all_finishing child" value="" type="checkbox"
                                        checked>
                                    Color Same as Previous: {{ @$order_detail->previous_order_ref }}
                                </label>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@endforeach
@if ($type == 1)
    <div class="col-md-6 col-xs-6 col-sm-6">
        <div style="display: flex">
            <h4
                style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                Thickness:</h4>

            <div class="row" style="display: flex;padding: 10px 30px; ">
                <label for="">Micron:</label>
                <select class="micron_dropdown micro" name="micro[][]" id="" required
                    @if (@$order_detail && method_exists($order_detail, 'thickness')) title="{{ @$order_detail->thickness() }}" @endif
                    style=" color:@if (@$order_detail && method_exists($order_detail, 'thickness')) {{ color_change(@$order_detail->thickness_micro, @$order_detail->thickness()) }}; @endif font-size: 12px; font-weight: 700; "
                    style="font-size: 17px">
                    <option value="">Select Option</option>
                    @foreach (thicknessMicrons() as $micro)
                        <option value="{{ $micro }}" @if (@$order_detail->thickness_micro == $micro) selected @endif>
                            {{ $micro }}
                        </option>
                    @endforeach
                </select>


                <label for="">Mil:</label>
                <input type="text" class="mil" name="mil[][]" value="{{ @$order_detail->thickness_mil }}"
                    readonly style="font-size: 17px;width: 40%">

            </div>
        </div>
    </div>
                    @if($subcategory->id==256)
                        <div class="col-md-6 col-xs-6 col-sm-6" style="display: none">
                            <div style="display: flex">
                                <h4
                                    style="height:40px;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">
                                    No of Ups Peptide Strip:</h4>

                                <div class="row" style="display: flex;padding: 10px 30px; ">
                                    <input type="number" class="no_of_ups_peptide_strip form-control" required name="no_of_ups_peptide_strip[][]" value="{{ @$order_detail->no_of_ups_peptide_strip ?? 1 }}"
                                            style="font-size: 17px;width: 100%">

                                </div>
                            </div>
                        </div>

                        @endif

                    @endif
</div>
</div>
</div>
@if ($calculationView || !empty($createOrEditPage))
    @include('vendor.voyager.us_customer_order_leatest.query.project-attachments')
@endif
<div class="col-md-12" style="margin-bottom: 20px">
    <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Any Special
        Requirement</h3>
</div>
<div class="col-md-12 col-xs-12 col-sm-12 hide-on-collapse">
    <textarea class="form-control" name="special_requirement[]" rows="3">{{ @$order_detail->special_requirement }}
    </textarea>
</div>
