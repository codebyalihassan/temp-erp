@extends('voyager::master')
@php  $customerset=new App\Pdf(); @endphp
@can('add',$customerset)
    @section('css')
        <style>
            .color {
                color: red;
            }
            #showCopiedSkuNames input{
                margin-bottom: 10px;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Copy Sku Names
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form action="{{url("admin/pdfs/{$pdf->serial}/update-copy-sku-names")}}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="panel-body">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Current Order:<span
                                                class="color">*</span></label>
                                        <input class="form-control" readonly value="{{$pdf->name}}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Copy From:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" name="detail_id" required
                                                onchange="showSkuNames(this)">
                                            <option value="">Please Select</option>
                                            @foreach($skuNames as $skuName)
                                                <option value="{{$skuName["id"]}}"
                                                        data-skuNames="{{$skuName["names"]}}">{{$skuName["heading"]}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" id="showCopiedSkuNames">
                                        <label class="font-weight-bold" for="name">Sku Names</label>
                                    </div>
                                </div>
                            </div>

                            <div class="panel-footer">
                                <button type="submit" name="status" value="save" class="btn btn-primary save">
                                    {{ __('voyager::generic.save') }}
                                </button>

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
        const showCopiedSkuNames = document.getElementById("showCopiedSkuNames")

        function showSkuNames(selectElement) {
            removeInputs()
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const names = selectedOption.getAttribute("data-skuNames");
            const skuNames = names.split(",,, ")
            skuNames.forEach((skuName) => {
                const input = document.createElement("input")
                input.type = "text"
                input.value = skuName
                input.readOnly = true
                input.classList.add("form-control")
                showCopiedSkuNames.appendChild(input)
            })
        }

        function removeInputs() {
            const inputs = showCopiedSkuNames.querySelectorAll("input")
            inputs.forEach((input) => {
                input.remove()
            })
        }
    </script>

@stop
