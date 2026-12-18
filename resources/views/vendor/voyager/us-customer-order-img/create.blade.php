@extends('voyager::master')
@php  ($customerset=App\Models\UsCustomerOrderImg::first())
@can('add',$customerset)
    @section('css')
        <style>
            .color {
                color: red;
            }

            .finishes-option {
                display: flex;
                margin-top: 5px;
            }

            .option-checkbox {
                width: 30%;
            }

            .option-select {
                width: 20%;
            }

            #attributes {
                padding-left: 50px;
            }

            .italic-font {
                font-style: italic;
                font-weight: 500 !important;
                color: green;
            }

            @media print {

                .color {
                    color: red;
                }

                .finishes-option {
                    display: flex;
                    margin-top: 5px;
                }

                .option-checkbox {
                    width: 20%;
                }

                .option-select {
                    width: 50%;
                }


                #attributes {
                    padding-left: 50px;
                }

                .option-select {
                    display: none;
                }

                .panel-footer {
                    display: none;
                }

                #newRow {
                    display: flex;
                }

                .no-print {
                    display: none;
                }

                .file-type {
                    margin-top: 10px;
                }

            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add New Customer Image
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <form
                            action="{{@$img ? url('admin/us-customer-order-img/'.$img->id) : url('admin/us-customer-order-img')}}"
                            method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            @if(@$img)
                                @method("PUT")
                            @endif
                            <input type="hidden" id="image" name="image">
                            <input type="hidden" id="image-name" name="image_name">
                            <div class="panel-body">
                                <div class="no-print">
                                    <div class="form-group  col-md-12 ">
                                        <label class="control-label" for="name">Image</label>
                                        <input type="file" name="img" id="file" accept="image/*"
                                               @if(!@$img) required @endif>
                                    </div>

                                </div>
                                @if(@$img)
                                    <img src="{{ asset('storage/' . $img->name) }}" style="width: 100px; height: 100px;">
                                @endif


                                <div class="form-group  col-md-12 ">

                                    <label class="control-label" for="name">Img Name</label>
                                    <input type="text" class="form-control" name="name"
                                           placeholder="Img Name" @if(!@$img) required @endif
                                           value="{{@$img->img_name ?? ''}}">


                                </div>
                                <div class="form-group  col-md-4 ">

                                    @php($selectedDimension = @$img->dimension ?? 4)
                                    <label class="control-label">No Of Dimensions</label>
                                    <select class="form-control select2 dimension" id="dimension"
                                            onchange="addDimension(this)" required
                                            name="dimension">
                                        <option readonly value="">Select One</option>
                                        @foreach(range(1, 6) as $number)
                                            <option @if(@$img && $img->dimension == $number) selected
                                                    @endif value="{{$number}}"
                                                    @if($number == $selectedDimension) selected @endif>{{$number}} Dimension
                                            </option>
                                        @endforeach

                                    </select>


                                </div>

                                <div id="newRow">
                                    @if(@$img)
                                        @php($dimension_name = json_decode($img->dimension_name))
                                        @foreach(range(1, (int)$img->dimension) as $key => $number)
                                            <div class="col-md-1">
                                                Dimension {{$number}}
                                                <label class="checkbox-inline"></label>
                                                <input type="text" name="dimension_name[]"
                                                       value="{{@$dimension_name[$key]}}">
                                            </div>
                                        @endforeach
                                    @else
                                        @php($dimension_name = ["L","W","H","G"])
                                        @foreach(range(1,4) as $number_key => $number)
                                            <div class="col-md-1">
                                                Dimension {{$number}}
                                                <label class="checkbox-inline"></label>
                                                <input type="text" name="dimension_name[]"
                                                       value="{{$dimension_name[$number_key]}}">
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                                <div class="form-group  col-md-12 file-type">
                                    <label class="control-label" for="name">File Type</label>
                                    <select id="file-type" class="form-control select2" required name="type">
                                        <option readonly value="">Select One</option>
                                        @php($selectedFileTypeId = @$img ? $img->type : 2)
                                        @foreach($filetype as $type)
{{--                                                                                        @dd($type->id,$type->all_attributes)--}}
                                            <option value="{{$type->id}}"
                                                    @if($selectedFileTypeId == $type->id) selected @endif
                                                    data-attributes="{{$type->all_attributes}}">{{$type->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row">

                                    <div id="attributes" class="checkbox">
                                        @foreach($attributes as $key => $options)
                                            @php($modifiedKey = ucwords(str_replace("_", " ", $key)))
                                            @php($selectedOptions = @$img ? $img->options->pluck('id')->toArray() : [])
                                            @php($optionsSelectType = @$img ? $img->options_select_type : [])
                                            <div class="col-md-12">
                                                <input type="checkbox" id="{{$key}}" class="attr">
                                                <label for="{{$key}}"><strong>{{$modifiedKey}}</strong></label>
                                                <ul>
                                                    @foreach($options as $option)
{{--                                                        @dd($option)--}}

                                                        @php($optionSelectType = @$option->select_type)
                                                        @php($optionId = $option->id)
                                                        @php($selectTypeAttribute = $optionSelectType === "selected" ? "checked" : ($optionSelectType === "permanent_selected" ? "checked disabled" : ""))
                                                        @php($italicFontClass = in_array($optionSelectType,["selected","permanent_selected"]) ? "italic-font" : "")
                                                        <li class="finishes-option">
                                                            <div class="option-checkbox">
                                                                <input type="checkbox"
                                                                       id="option-{{$key}}-{{$option->id}}"
                                                                       name="options[]"
                                                                       class="options-{{$key}} option"
                                                                       value="{{$option->id}}"
                                                                       @if(in_array($option->id,$selectedOptions)) checked @endif
                                                                    {{$selectTypeAttribute}}
                                                                >
                                                                <label class="{{$italicFontClass}}"
                                                                       for="option-{{$key}}-{{@$option->id}}">{{@$option->name}}   @if($option->status_active==0) <span style="color: red; font-weight: bold">( Disable )</span> @endif</label>
                                                            </div>
                                                            <div class="option-select">
                                                                <select name="option_detail[{{$option->id}}]"
                                                                        class="form-control option_detail">
                                                                    <option value="">--Please Select--</option>
                                                                    @foreach(["selected","permanent_selected"] as $selectType)
                                                                        @php($isSelected = ((array_key_exists($optionId,$optionsSelectType) && ($optionsSelectType[$optionId] == $selectType))) ? "selected" : "")
                                                                        <option
                                                                            value="{{$selectType}}" {{$isSelected}}>{{ucwords(str_replace("_"," ",$selectType))}}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')

    <script>
        $(document).ready(function(){
{{--    @if(@$selectedOptions)--}}
{{--        @if--}}
{{--    @if(count(@$selectedOptions)==0)--}}
{{--    $("input[type='checkbox']").prop('checked', true);--}}

{{--            @endif--}}
{{--            @endif--}}
        });


        const newRow = document.getElementById('newRow');
        const attributesDiv = document.getElementById("attributes");

        const file = document.getElementById("file");
        file.addEventListener('change', function (event) {
            const file = event.target.files[0];
            document.getElementById("image-name").value = file.name;
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const base64Image = e.target.result;
                    document.getElementById("image").value = base64Image;
                    console.log('Base64 image:', base64Image);
                };
                reader.readAsDataURL(file);
            }
        })


        $(document).on("change", "#file-type", function () {
            const selected = $(this).find(":selected");
            const attributes = selected.data("attributes");
            attributesDiv.innerHTML = attributeOptionsHTML(attributes);
        })
        $(document).on("click", ".attr", function () {
            const isChecked = this.checked
            const id = this.id
            const options = document.getElementsByClassName("options-" + id);
            options.forEach(function (option) {
                option.checked = isChecked
            })
        })

        $(document).on("click", ".option", function () {
            const id = this.id
            const arr = id.split('-');
            const attrID = arr[1]
            const attr = document.getElementById(attrID);
            let isChecked = this.checked
            if (isChecked) {
                const liTag = attr.parentElement
                const options = liTag.querySelectorAll('.option')
                $.each(options, function (index, input) {
                    if (!input.checked) {
                        isChecked = false
                        return false
                    }
                })
            }
            attr.checked = isChecked
        })

        function attributeOptionsHTML(attributes) {
            let html = '';
            if (attributes) {
                $.each(attributes, function (index, options) {
                    html += `<div class="col-md-12"><input type="checkbox" id="${index}" class="attr"><label for="${index}"><strong>${ucWordsReplace(index)}</strong></label><ul>`;
                    options.forEach(function (option) {
                        const selectType = option.select_type
                        const selectTypeAttribute = selectType === "selected" ? "checked" : (selectType === "permanent_selected" ? "checked disabled" : "")
                        const italicStyle = selectType === "selected" || selectType === "permanent_selected" ? "italic-font" : ""
                        const optionDetailHTML = getOptionDetailHTML(null);
                        const id = `option-${index}-${option.id}`;
                        const classes = `options-${index} option`;
                        html += `<li class="finishes-option">
<div class="option-checkbox"><input type="checkbox" id="${id}" name="options[]" class="${classes}" value="${option.id}" ${selectTypeAttribute}><label class="${italicStyle}" for="${id}">${option.name}</label></div>
<div class="option-select"><select name="option_detail[${option.id}]" class="form-control option_detail">${optionDetailHTML}</select></div>
</li>`
                    })
                    html += `</ul></div>`;
                })
            }
            return html;
        }

        function getOptionDetailHTML(selectType = null) {
            const options = ["selected", "permanent_selected"];
            let html = '<option value="">--Please Select--</option>';
            options.forEach(function (option) {
                html += `<option value="${option}" ${selectType === option ? 'selected' : ''}>${ucWordsReplace(option)}</option>`
            })
            return html;
        }

        function ucWordsReplace(str) {
            return str.replace(/_/g, ' ').replace(/\b\w/g, char => char.toUpperCase());
        }

        function addDimension(element) {
            const number = parseInt(element.value);
            let x = 1;
            let html = '';
            const dimentions = dimensionNames();
            while (x <= number) {
                console.log(dimentions[x]);
                html += `<div class="col-md-1">Dimension ' ${x} '<label class="checkbox-inline"></label> <input type="text" name="dimension_name[]" value="${dimentions[x]}"> </div>`;
                x++;
            }
            newRow.innerHTML = html;
        }

        function dimensionNames() {
            return {1: "L", 2: "W", 3: "H", 4: "G", 5: "", 6: "", 7: "", 8: "", 9: "", 10: ""};
        }


    </script>
@endsection
