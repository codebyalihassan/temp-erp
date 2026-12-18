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
                width: 20%;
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
           Add New Location
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <form
                            action="{{@$location ? url('admin/locations/'.$location->id) : url('admin/locations')}}"
                            method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            @if(@$location)
                                @method("PUT")
                            @endif

                            <div class="panel-body">
                                <div class="form-group  col-md-12 ">

                                    <label class="control-label" for="name">Location Name</label>
                                    <input type="text" class="form-control" name="name" placeholder="Location Name" value="{{@$location->name}}">
                                </div>
                                <div class="form-group  col-md-4 ">

                                    <label class="control-label">Country</label>
                                  <select name="country" class="form-control select2" required>
                                      <option value="">Select Country</option>
                                      @foreach($country as $singlecountry)
                                          <option  @if(@$location->country==$singlecountry->id) selected @endif value="{{$singlecountry->id}}">{{$singlecountry->name}}</option>
                                      @endforeach
                                  </select>


                                </div>
{{--@dd( $location->location_wise_finishing)--}}
                                <div class="form-group  col-md-12 file-type">
                                    <label class="control-label" for="name">File Type</label>
                                    <select id="file-type" class="form-control select2" required name="type">
                                        <option readonly value="">Select One</option>
                                        @php($selectedFileTypeId = @$location ? $location->location_wise_finishing[0]->type : 2)
                                        @foreach($filetype as $type)
{{--                                                                                        @dd($type->id,$type->all_attributes)--}}
                                            <option value="{{$type->id}}"
                                                    @if($selectedFileTypeId == $type->id) selected @endif
                                                    data-attributes="{{$type->all_material_finishes}}">{{$type->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row">

                                    <div id="attributes" class="checkbox">
                                        @foreach($attributes as $key => $options)
                                            @php($modifiedKey = ucwords(str_replace("_", " ", $key)))
                                            @php($selectedOptions = @$location ? $location->location_wise_material->pluck('material_id')->toArray() : [])
                                            <div class="col-md-12">
                                                <input type="checkbox" id="{{$key}}" class="attr">
                                                <label for="{{$key}}"><strong>{{$modifiedKey}}</strong></label>
                                                <ul>
                                                    @foreach($options as $option)
                                                        @if($key=="material")
                                                            <li class="finishes-option">
                                                                <div class="option-checkbox">
                                                                    <input type="checkbox"
                                                                           id="option-{{$key}}-{{$option->id}}"
                                                                           name="material[]"
                                                                           class="options-{{$key}} option"
                                                                           value="{{$option->id}}"  @if(in_array($option->id,$selectedOptions)) checked @endif

                                                                    >
                                                                    <label class="{{$italicFontClass}}"
                                                                           for="option-{{$key}}-{{$option->id}}">{{@$option->product_name}}</label>
                                                                </div>

                                                            </li>
                                                        @else
                                                        @php($optionSelectType = $option->select_type)
                                                        @php($optionId = $option->id)
                                                            @php($selectedOptions = @$location ? $location->location_wise_finishing->pluck('finishing_id')->toArray() : [])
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
                                                                       for="option-{{$key}}-{{$option->id}}">{{$option->name}}</label>
                                                            </div>

                                                        </li>
                                                        @endif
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
                        if(index=="material") {
                            html += `<li class="finishes-option">
<div class="option-checkbox"><input type="checkbox" id="${id}" name="material[]" class="${classes}" value="${option.id}" ${selectTypeAttribute}><label class="${italicStyle}" for="${id}">${option.product_name}</label></div>
</li>`
                        }else{
                            html += `<li class="finishes-option">
<div class="option-checkbox"><input type="checkbox" id="${id}" name="options[]" class="${classes}" value="${option.id}" ${selectTypeAttribute}><label class="${italicStyle}" for="${id}">${option.name}</label></div>
</li>`

                        }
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
