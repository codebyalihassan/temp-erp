<legend class="" style="">Dimension, Material & Finishes</legend>
<div class="row" style="padding:0px 10px; align-items: center">

    @php
        $pdfDimensions = @$pdf->dimension;
        $pdfDimensions = $pdfDimensions ? json_decode($pdfDimensions) : [];
        $selectedFinishesIdsWithValue = [];
        if(@$pdf){
            $selectedFinishesIdsWithValue = $pdf->pdf_finishes->pluck("value","finishing_option_id")->toArray();
        }
        $showChanging = checkUserRoles("admin","Designer") && $lastVersion;
        $previousDimensions = [];
        if($showChanging){
            $previousDimensions = json_decode($lastVersion->dimension);
        }
    @endphp
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold heading">Cads:<span
                    class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group">
            @if($showChanging && $lastVersion->cad_id != $pdf->cad_id)
                <label class="font-weight-bold" style="color:red;">{{@$lastVersion->cad->cad_no}}
                    || {{@$lastVersion->cad->name}}</label>
            @endif
            <select class="form-control cad_id @if(!$disable) select2 @endif" name="cad_id" required
                    @if($disable) disabled readonly @endif>
                <option value="">Please Select:</option>
                @foreach($cads as $key => $cad)
                    <option value="{{@$cad->id}}" data-dimension="{{$cad->dimension}}"
                            @if(@$cad->id == @$pdf->cad_id) selected @endif
                    >{{@$cad->cad_no}} || {{$cad->name}}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
<div class="row" style="padding:0px 10px;">
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold heading">Dimensions:<span
                    class="color">*</span></label>
        </div>
    </div>
    @foreach(json_decode($product->dimension_name) as $keyDim => $dim)
        <div class="col-md-2">
            @if($previousDimensions && @$previousDimensions[$keyDim])
                <label style="padding-left: 25px;color:red;">{{$previousDimensions[$keyDim]}}</label>
            @endif
            <div class="form-group" style="display: flex;align-items: center">
                <span style="padding-right: 5px">{{ucfirst($dim)}}:</span>
                <input type="number" disabled
                       class="form-control dimensions"
                       value="{{@$pdfDimensions[$keyDim]}}">
            </div>
        </div>
    @endforeach
</div>

<div class="row" style="padding:0px 10px;">
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold heading">Material:<span
                    class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group">
            @if($showChanging && $lastVersion->material_id != $pdf->material_id)
                <label class="font-weight-bold" style="color:red;">{{@$lastVersion->material->product_name}}</label>
            @endif
            <select class="form-control @if(!$disable) select2 @endif" name="material" required @if($disable) disabled
                    readonly @endif>
                <option value="">Please Select:</option>
                @foreach($materials as $id => $name)
                    <option value="{{$id}}"
                            @if(@$pdf->material_id == $id) selected @endif
                    >{{$name}}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
@if($type==3)
    @php
        $selectedDirection =  @$pdf->direction ?? "Right Side First";
        $selectedLabelType =  @$pdf->label_type ?? "1";
    @endphp
    <div class="row labels" style="padding:0px 10px;">
        <div class="col-md-12"
             style="justify-content: center;display: flex;gap: 12px;">
            @foreach($label_types as $label_key => $label_type)
                @if($label_type->id == 2 || $product->id != 161)
                    <div class="main_cat">
                        <img class="labelType"
                             data-id="{{$label_type->id}}"
                             style="width: 90px;height: 90px;border: 1px solid black;border-radius: 20px;"
                             src="https://erp.print247.us/storage/{{$label_type->image}}">
                        <span class="label tick @if($label_type->id==$selectedLabelType) @else hidden @endif ">✔</span>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
    <div class="row label_details @if($selectedLabelType != 1) hidden @endif " style="padding:0px 10px;">
        <div class="col-md-2">
            <div class="form-group">
                <label class="font-weight-bold heading">Direction:<span
                        class="color">*</span></label>
            </div>
        </div>
        <div class="col-md-10">
            @foreach($queryDirections as $tag => $directions)
                <div class="row" style="display: flex;align-items: center">


                    <div class="col-md-1"></div>
                    <div class="col-md-1">{{$tag}}</div>
                    <div class="col-md-8" style="display: flex;">
                        @foreach($directions as $direction_key => $direction)
                            <div class="main_cat">
                                <img class="label_direction"
                                     data-id="{{$direction->value}}"
                                     style="width: 70px;height: 70px;border: 1px solid black;border-radius: 20px;"
                                     src="https://erp.print247.us/storage/{{$direction->img}}">
                                <span
                                    class="direction tick  @if($direction->value==$selectedDirection) @else hidden @endif">
                                                                ✔</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label class="font-weight-bold">Core Dia: </label>
                <select class="form-control" name="core_dia" @if($disable) readonly @endif>
                    <option value="">Please Select</option>
                    @foreach([1,3] as $core_dia)
                        <option value="{{$core_dia}}"
                                @if(@$pdf->core_dia == $core_dia) selected @endif >{{$core_dia}}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <div class="form-group">
                    <label class="font-weight-bold">No of label per roll: </label>
                    <input type="number" class="form-control" @if($disable) readonly @endif
                    name="no_of_label_per_roll" value="{{@$pdf->no_of_label_per_roll}}">
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <div class="form-group">
                    <label class="font-weight-bold">Maximum Rol Dia: </label>
                    <input type="number" class="form-control" @if($disable) readonly @endif
                    name="maximum_roll_dia" value="{{@$pdf->maximum_roll_dia}}">
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" name="label_type" class="label_type" value="{{$selectedLabelType}}">
    <input type="hidden" name="direction" class="direction" value="{{$selectedDirection}}">

    <div class="row label_details" style="padding:0px 10px;">

    </div>
@endif

@php
    $attributes = array_keys($finishes);
    if($type == 1){
        $attributes[] = "Thickness";
    }
    $chunks = array_chunk($attributes, 2);
    $previousFinishIds = $lastVersion ? json_decode($lastVersion->finishes) : [];

@endphp
@foreach($chunks as $attr_options)
    <div class="row" style="padding:0px 10px;">
        @foreach($attr_options as $attr)
            <div class="col-md-2">
                <div class="form-group">
                    <label class="font-weight-bold heading">{{$attr}}: </label>
                </div>
            </div>
            @if($attr == "Thickness")
                <div class="col-md-4 thickness">
                    <label for="">Micron:</label>
                    <select class="micron_dropdown micro" name="micro" @if($disable) disabled @else required @endif
                    style="font-size: 12px; font-weight: 700; "
                            @if($disable) readonly @endif
                    >
                        <option value="">Select Option</option>
                        @foreach(thicknessMicrons() as $micro)
                            <option value="{{$micro}}"
                                    @if(@$pdf->thickness_micron == $micro) selected @endif
                            >
                                {{$micro}}
                            </option>
                        @endforeach
                    </select>@if($showChanging && $lastVersion->thickness_micron != $pdf->thickness_micron)<span style="color:red;">({{$lastVersion->thickness_micron}})</span>@endif
                    <br>
                    <label for="">Mil:</label>
                    <input type="text" class="mil" name="mil" readonly value="{{@$pdf->thickness_mill}}"
                           style="font-size: 17px;width: 40%">
                </div>
            @else

                @php $options = @$finishes[$attr]; @endphp

                <div class="col-md-4 finishes">
                    @foreach($options as $option)
                        @php
                            $selectType = @$optionsSelectType[$option->id] ?? "";
                            if(@$pdf){
                                $inputAttributes = in_array($option->id,array_keys($selectedFinishesIdsWithValue ?? [])) ? "checked" : "";
                            }else{
                                $inputAttributes = in_array($selectType,["selected","permanent_selected"]) ? "checked" : "";
                            }
                            $color = "black";
                            if($lastVersion){
                                 if($inputAttributes == "checked" && !in_array($option->id,$previousFinishIds)){
                                     $color = "green";
                                 }elseif($inputAttributes != "checked" && in_array($option->id,$previousFinishIds)){
                                     $color = "red";
                                 }
                            }

                            $isInput = $option->input == 1;
                            $hasChildren = $option->children->count() > 0;
                        @endphp
                        <div class="form-check">
                            <input
                                class="form-check-input @if($disable) disable-input @else {{$selectType}} @endif @if($hasChildren) parent-finish @endif @if($isInput == 1 || $option->id == 239) input-checkbox @endif
                                                        @if(in_array($attr,["Hang Hole","Tear Notch"])) select-one @endif"
                                {{$inputAttributes}} type="checkbox"
                                @if($hasChildren) data-default-child="{{ $option->default_child_id }}" @endif
                                id="finish-{{$option->id}}">
                            <label class="form-check-label" style="color: {{@$color}}"
                                   for="finish-{{$option->id}}">
                                {{$option->name}}
                            </label>
                        </div>
                        @if($hasChildren)
                            <div class="children finish-{{$option->id}}"
                                 style="@if($inputAttributes == "checked") @else display: none; @endif margin-left: 20px">
                                @foreach($option->children as $child)
                                    @php
                                        $selectType = @$optionsSelectType[$child->id] ?? "";
                                        if(@$pdf){
                                            $inputAttributes = in_array($child->id,array_keys($selectedFinishesIdsWithValue ?? [])) ? "checked" : "";
                                        }else{
                                            $inputAttributes = in_array($selectType,["selected","permanent_selected"]) ? "checked" : "";
                                        }
                                    @endphp

                                    <div class="form-check">
                                        <input
                                            class="form-check-input @if($disable) disable-input @else {{$selectType}} @endif child "
                                            {{$inputAttributes}} type="checkbox"
                                            value=""
                                            id="finish-{{$child->id}}">
                                        <label class="form-check-label"
                                               for="finish-{{$child->id}}">
                                            {{$child->name}}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if($option->id == 239)
                            @php $selectedSpoutSize = $selectedFinishesIdsWithValue[$option->id] ?? ''; @endphp
                            <div class="form-group input-finish-{{$option->id}}"
                                 style="@if($inputAttributes == "") display: none; @endif width:200px">
                                <select class="form-control spout-mylor" name="finish[{{$option->id}}]" @if($disable) disabled @endif>
                                    <option value="">Please Select</option>
                                    @foreach (mylarSpotOptions() as $size)
                                        <option @if ($selectedSpoutSize == $size) selected @endif
                                            value="{{ $size }}">{{ $size }}</option>
                                    @endforeach
                                    @if(!empty($selectedSpoutSize) && !in_array($selectedSpoutSize, mylarSpotOptions()))
                                        <option value="{{ $selectedSpoutSize }}" selected>{{ $selectedSpoutSize }}</option>
                                    @endif
                                </select>
                            </div>
                        @elseif($isInput)
                            <div class="form-group input-finish-{{$option->id}}"
                                 style="@if($inputAttributes == "") display: none; @endif width:200px">
                                <input class="form-control"
                                       @if(in_array($option->id,[4,24,57,108]))
                                           type="number" min="1" max="6"
                                       @else
                                           type="text"
                                       @endif
                                       value="{{@$selectedFinishesIdsWithValue[$option->id]}}"
                                       @if($disable) readonly @endif

                                       name="finish[{{$option->id}}]">
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

        @endforeach
    </div>
@endforeach
