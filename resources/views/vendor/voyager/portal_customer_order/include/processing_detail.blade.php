<style>
    label {
        font-size: 15px;
    }
    td {
        line-height: 1;
    }
    .tablenew {
        margin-left: 0px;
    }
    .heading_label{
        padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px
    }
</style>
@php

$orderFormNew=\App\Models\JobOrder::find($orderForm->id);
$all_finishes=json_decode(@$orderFormNew->all_finishing);
$finishOptions=\App\FinishingOption::whereIn('id',$all_finishes)->get();

// Group by the 'attribute' column
$groupedByAttribute = $finishOptions->groupBy('finishing_attribute');
$all_finishing_by_its_attribute = [];
// Example: looping through
foreach ($groupedByAttribute as $attribute => $options) {
    $attribute_name=\App\FinishingAttribute::find($attribute)->name;
    foreach ($options as $option) {
      $all_finishing_by_its_attribute[$attribute_name][]=$option->name;
    }
}


$isFilmRoll = @$orderFormNew->product_id == 51 && (int)@$orderFormNew->pdf_id > 19188;
$pdf = App\Pdf::find(@$orderFormNew->pdf_id);
@endphp
<tr>
    <td colspan="5">
        <table class="tablenew">
            @if($orderFormNew->material->product_name)
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray heading_label">Material:</h6>
                    </td>
                    <td colspan="4">
                        <div class="row" style="margin-left: 10px">
                            {{@$orderFormNew->material->product_name}}
                        </div>
                    </td>
                </tr>
            @endif
            @foreach($all_finishing_by_its_attribute as $key=>$attribute)
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray heading_label">{{$key}}:</h6>
                    </td>
                    <td colspan="4">
                        <div class="row" style="margin-left: 10px">
                         {{implode(",",$attribute)}}
                        </div>
                    </td>
                </tr>
            @endforeach
            @if($orderFormNew->barrier_material)
                    <tr>
                        <td colspan="1">
                             <p class="bg-gray heading_label">Barrier Material:</p>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                               {{json_decode($orderFormNew->barrier_material)}}
                            </div>
                        </td>
                    </tr>
            @endif
            @if(@$orderFormNew->print_machine=="gravure")
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Recommended:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                Production With Plates
                            </div>
                        </td>
                    </tr>
                @endif
                @if($orderFormNew->file_type==1)

                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray heading_label">Zipper:</h6>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            {{$orderFormNew->zipper}}
                        </div>
                    </td>
                    <td colspan="1">
                        <h6 class="bg-gray heading_label">Thickness:</h6>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            {{$orderFormNew->thickness_micro}}-µm
                        </div>
                    </td>
                </tr>
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Tear Notch:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                @if(@$orderFormNew->tear_notch==1)
                                    Yes
                                @else
                                    No
                                @endif
                            </div>
                        </td>

                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Hang Hole:</h6>
                        </td>
                        <td colspan="1">
                            <div class="row" style="margin-left: 10px">
                                @if(@$orderFormNew->hang_hole==1)
                                    Yes ({{$orderFormNew->hole}})
                                @else
                                    No
                                @endif

                            </div>
                        </td>
                    </tr>
                @endif
                @if(@$isFilmRoll && @$pdf && $orderFormNew->file_type==1)

                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Outer Dia:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$pdf->outer_diameter}}
                            </div>
                        </td>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Core Dia:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$pdf->core_diameter}}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Ups On Roll:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$pdf->ups_on_roll ?? ''}}
                            </div>
                        </td>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Eye Mark:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$pdf->eye_mark ? ucwords(str_replace('_', ' ', @$pdf->eye_mark)) : ''}}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        @php
                            $label_type = App\QueryDirection::where('name2', @$pdf->roll_direction)->first();
                        @endphp
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Direction:</h6>
                        </td>
                        <td colspan="2">
                            @if(@$label_type)
                                <img src="{{url('storage/'.@$label_type->img)}}"
                                     style="width: 100px;height: 100px">
                            @endif
                        </td>
                    </tr>
                @endif
                @if($orderFormNew->file_type==3)

                @if(@$orderFormNew->label_type==2 || @$orderFormNew->label_type==3)



                @else
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Direction:</h6>
                        </td>
                        @php
                            $direction = $orderFormNew->direction;
                             if (is_numeric($direction)) {
                                $direction = (int) $direction;
                            } else {
                                $direction = (string) $direction;
                            }
                        @endphp
                        @if(is_int($direction))
                            @php
                                $label_type=App\QueryDirection::where('id',$direction)->first();
                            @endphp
                        @else
                            @php
                                $label_type=App\QueryDirection::where('value',$direction)->first();
                            @endphp
                        @endif

                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$orderFormNew->value ?? $orderFormNew->direction}}
                            </div>
                        </td>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Core Dia:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{$orderFormNew->core_dia}}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">No of Label Per Roll:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$orderFormNew->no_of_label_per_roll}}
                            </div>
                        </td>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Maximum Roll Dia:</h6>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{@$orderFormNew->maximum_roll_dia}}
                            </div>
                        </td>
                    </tr>

                    <tr>

                        <td colspan="1"><h6 class="bg-gray"
                                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Direction:</p></td>
                        <td colspan="5">
                            <img src="https://erp.print247.us/storage/{{@$label_type->img}}"
                                 style="width: 100px;height: 100px">
                        </td>
                    </tr>
                @endif
                @if(@$orderFormNew->label_type)
                    @php
                        $label_type=App\LabelType::find($orderFormNew->label_type);
                    @endphp
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Query Image:</h6>
                        </td>
                        <td colspan="5">
                            <img src="https://erp.print247.us/storage/{{@$label_type->image}}"
                                 style="width: 100px;height: 100px">
                        </td>
                    </tr>
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray heading_label">Query Name:</h6>
                        </td>
                        <td colspan="5">
                            {{@$label_type->name}}
                        </td>
                    </tr>
                @else

                @endif
                @endif
        </table>
    </td>
</tr>


@php

    $pdf=\App\Pdf::find($data->pdf_id);

@endphp

@if(@$orderFormNew->previous_order_ref!=null)
    <tr>
        <td colspan="1">
            <h6 class="bg-gray heading_label">Important:</h6>
        </td>
        <td colspan="4">
            Color Same as Previous:
            <a href="{{ url('dynamic-order-form/' . $orderFormNew->previous_order_ref) }}?pdf=3&ref=1" style="text-decoration: none">
                {{ @$orderFormNew->previous_order_ref }}
            </a>
        </td>
    </tr>

@endif
@if(@$pdf)
<tr>
    <td colspan="1">
        <h6 class="bg-gray heading_label">Source File Link:</h6>
    </td>
    <td colspan="4"><a href="https://approve.print247.us/approve-pdf/{{$pdf->serial}}"><h6 class="bg-success"
                                                                                           style="padding: 8px 0px; width: 100%; text-align: center; border-radius: 0.2rem;margin-bottom: 5px;font-weight: bolder">
                Click Here!</p></a></td>
</tr>
    @endif

