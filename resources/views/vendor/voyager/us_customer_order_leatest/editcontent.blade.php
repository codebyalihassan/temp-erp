<div class="main_boxes opacity newOp main2" style="display: flex; margin: auto; justify-content: center; gap: 20px;">
    @php
        $projectCategoryMap = [
            1 => ['src' => '/img/box1.png', 'label' => 'Boxes', 'action' => '1', 'class' => 'gotomain'],
            2 => ['src' => '/img/box2.png', 'label' => 'Mylor Bags', 'action' => '0', 'class' => 'gotomain'],
            3 => ['src' => '/img/box3.png', 'label' => 'Label', 'action' => '2', 'class' => 'gotomain'],
            4 => ['src' => '/img/box4.png', 'label' => 'Rigid Box', 'action' => '3', 'class' => 'gotomain'],
            5 => ['src' => '/img/sinalite.png', 'label' => 'Sinalite', 'action' => null, 'class' => ''],
            6 => ['src' => '/img/box6.png', 'label' => 'Banner', 'action' => '0', 'class' => 'gotomain'],
            7 => ['src' => '/img/box7.png', 'label' => 'Label', 'action' => null, 'class' => 'gotomain'],
            8 => ['src' => '/img/box8.png', 'label' => 'Label', 'action' => '8', 'class' => 'gotomain'],
            9 => ['src' => '/img/box9.png', 'label' => 'Garment', 'action' => '1', 'class' => 'gotomain'],
            10 => ['src' => url('storage/file-types/February2024/rXhaG6bKGRrortkNrpf9.png'), 'label' => 'Other', 'action' => '2', 'class' => 'gotomain'],
        ];
        $projectCategory = $projectCategoryMap[$order_detail->type] ?? null;
    @endphp
    @if ($projectCategory)
        <div class="sub_selected project-category-with-links" style="width: 100%">
            <div class="project-category-with-links__row"
                style="display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; margin-bottom: 24px; padding: 0 40px 0 80px;">
                <div class="opacity newOp project-category-with-links__left" style="flex: 0 0 auto;">
                    <div style="display: flex; gap: 30px; align-items: center;">
                        <img class="{{ $projectCategory['class'] }}"
                            @if ($projectCategory['action'] !== null) data-action="{{ $projectCategory['action'] }}" @endif
                            alt="{{ $projectCategory['label'] }}"
                            src="{{ $projectCategory['src'] }}"
                            style="width: 159px; height: 111px;">
                        <div class="headings">
                            <p>Project</p>
                            <span>{{ $projectCategory['label'] }}</span>
                        </div>
                    </div>
                </div>
                @if (!empty($showLinkedQuotes))
                    <div class="project-category-with-links__right" style="flex: 1 1 auto; min-width: 0; max-width: 560px;">
                        @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-alert')
                        @include('vendor.voyager.us_customer_order_leatest.create.linked-quote-select', [
                            'selectedLinkedItems' => \App\Models\UsCustomerOrderLatestDetails::linkedChildSelections($order_detail),
                            'currentDetailId' => $order_detail->id,
                            'currentLinkedParentId' => $order_detail->linked_query_detail_id,
                            'currentLinkedParent' => $order_detail->linkedParentDetail,
                            'currentQuoteRef' => $order_taking->order_ref,
                            'currentProjectLabel' => 'P' . ($key11 + 1) . ' - ' . (trim((string) $order_detail->job_name) ?: 'Project line #' . $order_detail->id),
                            'linkedProjectIndex' => $key11,
                        ])
                    </div>
                @endif
            </div>
        </div>
    @endif
    {{--    @dd($order_detail);--}}
</div>
<div class="main_boxes opacity newOp main2" style="display: flex; margin: auto; justify-content: center; gap: 20px;">
    <input type="hidden" value="{{@$order_detail->type}}" class="type_main" name="type[]">

</div>


<div class="row">
    <div class="col-md-12">
        <h3 class=" " style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">Product Type</h3>
    </div>
</div>
<div class="row" style="margin-left: 100px">

    @if($order_detail->type!=5)
        <div style="display: flex;align-items: center">
            <div class="cards">
                <img src="https://erp.print247.us/storage/{{@$order_detail->usOrderdelImg->name}}" alt="box1"
                     class="imagesection" style="width: 132px; height: 110px;">
                <p class="imagetextsection">{{@$order_detail->usOrderdelImg->img_name}}</p></div>
            <input type="hidden" class="imagesectionid" name="imageid[]"
                   value="{{@$order_detail->usOrderdelImg->id}}">
            <div class="dimension_append" style="display: flex @if($isShowCadOption) flex-direction: column; @endif">
                @php
                    $dimension=json_decode(@$order_detail->usOrderdelImg->dimension_name);
                    $value=json_decode(@$order_detail->dimension);
                @endphp
                @if($dimension!=null)
                    @php
                        $name="dimensionall[$key11]"
                    @endphp

                    @foreach($dimension as $keydem=>$dt)
                        @if($isShowCadOption)
                            <div style="display:flex;flex-direction: row; justify-content: center;align-items: center">
                                @endif
                                <label
                                    style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">{{$dt}}</label>
                                <input style="width:200px" type="number" step="any" value="{{@$value[$keydem]}}" name="{{$name}}[]"
                                       @if($enable==1 && empty($quoteChangeRequestMode))  @else readonly @endif
                                       class="form-control dimension_append dimensionall"
                                       @if($isShowCadOption) @if($cadsInOtherQueries[$order_detail->id] != 0 && !checkUserRoles("it_department")) readonly @endif @endif>
                                @if($isShowCadOption)
                            </div>
                        @endif
                    @endforeach
                @endif

            </div>
            @php
                $requestURL = $_SERVER['REQUEST_URI'];
                $editView = strpos($requestURL, 'edit') !== false;
                $orderTypeForCad = @$order_detail->type == 1 ? 2 : ($order_detail->type == 2 ? 1 : $order_detail->type);
            @endphp
                <div style="display: grid;grid-template-columns: 1fr 1fr;grid-gap: 20px;align-items: flex-end; margin-left: 10px;">


            @if($isShowCadOption)
                <div
                    style="display: flex; flex-direction: column;">
                    <label>CAD# No</label>
                    <select @if($order_taking->id > 5006 && in_array($order_detail->type,[1,4]) && empty($quoteChangeRequestMode)) required
                            @endif name="cad_no_id[]" class="cad_no_id"
                            style="height:35px; font-size: 15px; "
                            @if(!empty($quoteChangeRequestMode)) disabled @endif>

                        @if($editView)
                            <option @if(@$order_detail->pdf_id) disabled @endif value="">Please Select</option>
                            @foreach($cads as $cad)
                                @if($cad->product_type == $orderTypeForCad && $cad->product == $order_detail->image)

                                    <option @if($order_detail->pdf_id == $cad->id) selected
                                            @endif data-dimension="{{$cad->dimension}}"
                                            data-design="{{$cad->manual_design->toJson()}}" value="{{$cad->id}}">
                                        CAD# {{@$cad->cad_no}} - {{@$cad->name}}</option>
                                @endif
                            @endforeach
                        @else
                            <option> CAD# {{@$order_detail->cad_no ?? @$order_detail->pdf->cad_no}}</option>
                        @endif
                    </select>
                    @if(!empty($quoteChangeRequestMode))
                        <input type="hidden" name="cad_no_id[]" value="{{ @$order_detail->pdf_id }}">
                    @endif
                </div>
                @php
                    $selectedCad = $cads->where("id",$order_detail->pdf_id)->first();
                    $designSelected = null;
                    if($selectedCad){
                        $designSelected = $selectedCad->manual_design->where("id",$order_detail->design_id)->first();
                    }
                @endphp
                <div style="display: flex; flex-direction: column;">
                    <label>Select Design</label>
                    <select name="design_id[]" class="design_id" style="height:35px; font-size: 15px; " @if(!empty($quoteChangeRequestMode)) disabled @endif>
                        @if($selectedCad)
                            <option value="">Please Select</option>
                            @foreach($selectedCad->manual_design as $design)
                                <option data-cad="{{$design->cad_id}}" value="{{$design->id}}"
                                        @if($order_detail->design_id == $design->id) selected @endif>{{$design->name}}</option>
                            @endforeach
                        @endif
                    </select>
                    @if(!empty($quoteChangeRequestMode))
                        <input type="hidden" name="design_id[]" value="{{ @$order_detail->design_id }}">
                    @endif
                </div>
            @endif

            @if(checkUserRoles("it_department"))
                <div style="display: flex; flex-direction: column;">
                    <label>Previous Order</label>
                    <select name="previous_order[]" class="previous_order select2" style="height:35px; font-size: 15px; ">
                        <option value="">Please Select</option>
                        @foreach($order_detail->previous_orders as $previousOrder)
                            <option data-detail="{{$previousOrder["query_detail_id"]}}"
                                    @if($order_detail->previous_order_ref == $previousOrder["order_ref"]) selected @endif>
                                {{$previousOrder["order_ref"]}}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="reprint_order_wrapper" style="display: none; flex-direction: column;">
                <label>Reprint Order <span class="reprint_order_asterisk" style="color: red; display: none;">*</span></label>
                <select name="reprint_order_id[]" class="reprint_order_id select2" style="height:35px; font-size: 15px; width: 100%; ">
                    <option value="">Please Select</option>
                        @foreach(getReprintOrders($order_taking->customer_id) as $reprintOrder)
                            <option value="{{$reprintOrder["id"]}}" @if($order_taking->tags == 1 &&  $order_detail->reprint_order_id == $reprintOrder["id"]) selected @endif>{{$reprintOrder["order_ref"]}}</option>
                            @endforeach
                    </select>
                </div>
            </div>
        </div>
    @endif
</div>
