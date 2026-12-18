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
   
</style>
@if ($order_detail->type == 1)
    @php

        $first = json_decode(@$order_detail->first);
        $glass = json_decode(@$order_detail->glass);
        $bossing = json_decode(@$order_detail->bossing);
        $cut = json_decode(@$order_detail->cut);

        $pasting = json_decode(@$order_detail->pasting);
        $extra_finishes = json_decode(@$order_detail->extra_finishes);
    @endphp

    {{-- @dd($order_detail->material) --}}
    <tr>
        <td colspan="5">
            <table class="tablenew">
                <tr>
                    <td colspan="1">
                        <h6>
                            Material:</h6>
                    </td>
                    <td colspan="4"><input type="text"
                            value="{{ @$data->order_takingDetail[0]->material->product_name ?? $order_detail->material->product_name }}"
                            class="form-control" id=""
                            style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <p class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Processing Colors:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if ($first)
                                {{ implode(',', $first) }}
                            @endif
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <p class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Finishes:</p>
                    </td>
                    <td colspan="2">
                        @if ($glass)
                            <div class="row" style="margin-left: 10px">
                                {{ implode(',', $glass) }}
                            </div>
                        @endif

                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <p class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Extra Finishes:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (is_array($cut))
                                {{ implode(',', $cut) }}
                            @endif
                            @if (is_array($bossing))
                                {{ implode(',', $bossing) }}
                            @endif
                            @if (is_array($extra_finishes))
                                {{ implode(',', $extra_finishes) }}
                            @endif

                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <p class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Standard Process:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (is_array($pasting))
                                {{ implode(',', $pasting) }}
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
@endif
@if ($order_detail->type == 2)

    @php
        $first = json_decode(@$order_detail->first);

        $mylor_gloss = json_decode(@$order_detail->glass);
        $mylor_barrier_material = json_decode(@$order_detail->barrier_material);
        $mylor_extra_finishes = json_decode(@$order_detail->extra_finishes);
        $valuable_finishes = (array) (@$order_detail->valuable_finishes ?? []);
        if (@$mylor_extra_finishes) {
            foreach ($mylor_extra_finishes as $__key => $mylor_extra_finishe) {
                $haveValue = @$valuable_finishes[$mylor_extra_finishe];
                $__val = $haveValue ? "($haveValue)" : '';
                $mylor_extra_finishes[$__key] = $mylor_extra_finishe . $__val;
            }
        }

        $isFilmRoll = @$order_detail->image == 51 && (int) @$dt->pdf_id > 19188;
        $pdf = App\Pdf::find(@$dt->pdf_id);
    @endphp
    {{--    @if (auth()->user()->id == 54) --}}
    {{--        @dd($data->order_takingDetail[0]->invoice_detail); --}}
    {{--    @endif --}}

    <tr>
        <td colspan="5">
            <table class="tablenew">
                @if (@$data->order_takingDetail[0]->invoice_detail->print_machine == 'gravure')
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Recommended:</p>
                        </td>
                        <td colspan="4"><input type="text" value="Production With Plates" class="form-control"
                                id=""
                                style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                        </td>
                    </tr>
                @endif
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Material:</h6>
                    </td>
                    <td colspan="4"><input type="text"
                            value="{{ @$data->order_takingDetail[0]->material->product_name }}" class="form-control"
                            id=""
                            style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray proc-pill"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Processing Colors:</h6>
                    </td>
                    <td colspan="4" style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                        <span class="proc-val" style="margin-left: 10px">
                            @if ($first)
                                {{ implode(',', $first) }}
                            @endif
                        </span>
                    </td>
                </tr>

                <tr>
                    <td colspan="5">
                        <table class="processing-split" width="100%" style="width:100%;table-layout:fixed;">
                            <tr>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 8px 3px 0;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Zipper:</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">{{ orderDetailZipperLabel($order_detail) }}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 0 3px 8px;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Thickness:</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">{{ $order_detail->thickness_micro }}-µm</span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td colspan="5">
                        <table class="processing-split" width="100%" style="width:100%;table-layout:fixed;">
                            <tr>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 8px 3px 0;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Finishes</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">
                                                    @if (@$mylor_gloss)
                                                        {{ implode(',', $mylor_gloss) }}
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 0 3px 8px;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Extra Finishes</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">
                                                    @if (is_array($mylor_extra_finishes))
                                                        {{ implode(',', $mylor_extra_finishes) }}
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td colspan="5">
                        <table class="processing-split" width="100%" style="width:100%;table-layout:fixed;">
                            <tr>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 8px 3px 0;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Tear Notch:</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">
                                                    @if (@$order_detail->tear_notch == 1)
                                                        Yes
                                                    @else
                                                        No
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 0 3px 8px;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Hang Hole:</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">
                                                    @if (@$order_detail->hanghole == 1)
                                                        Yes ({{ $order_detail->hole }})
                                                    @else
                                                        No
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                @if (@$isFilmRoll && @$pdf)

                    <tr>
                        <td colspan="5">
                            <table class="processing-split" width="100%" style="width:100%;table-layout:fixed;">
                                <tr>
                                    <td width="50%" style="width:50%;vertical-align:top;padding:3px 8px 3px 0;">
                                        <table width="100%" style="width:100%;table-layout:fixed;">
                                            <tr>
                                                <td width="110" style="width:110px;vertical-align:middle;">
                                                    <h6 class="bg-gray proc-pill"
                                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                        Outer Diameter:</h6>
                                                </td>
                                                <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                    <span class="proc-val">{{ @$pdf->outer_diameter }}</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td width="50%" style="width:50%;vertical-align:top;padding:3px 0 3px 8px;">
                                        <table width="100%" style="width:100%;table-layout:fixed;">
                                            <tr>
                                                <td width="110" style="width:110px;vertical-align:middle;">
                                                    <h6 class="bg-gray proc-pill"
                                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                        Core Diameter:</h6>
                                                </td>
                                                <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                    <span class="proc-val">{{ @$pdf->core_diameter }}</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">
                            <table class="processing-split" width="100%" style="width:100%;table-layout:fixed;">
                                <tr>
                                    <td width="50%" style="width:50%;vertical-align:top;padding:3px 8px 3px 0;">
                                        <table width="100%" style="width:100%;table-layout:fixed;">
                                            <tr>
                                                <td width="110" style="width:110px;vertical-align:middle;">
                                                    <h6 class="bg-gray proc-pill"
                                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                        Ups on Roll:</h6>
                                                </td>
                                                <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                    <span class="proc-val">{{ @$pdf->ups_on_roll ?? '' }}</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td width="50%" style="width:50%;vertical-align:top;padding:3px 0 3px 8px;">
                                        <table width="100%" style="width:100%;table-layout:fixed;">
                                            <tr>
                                                <td width="110" style="width:110px;vertical-align:middle;">
                                                    <h6 class="bg-gray proc-pill"
                                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                        Eye Mark:</h6>
                                                </td>
                                                <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                    <span class="proc-val">{{ @$pdf->eye_mark ? ucwords(str_replace('_', ' ', @$pdf->eye_mark)) : '' }}</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        @php
                            $label_type = App\QueryDirection::where('name2', @$pdf->roll_direction)->first();
                        @endphp
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Direction:</h6>
                        </td>
                        <td colspan="4">
                            @if (@$label_type)
                                <img src="{{ url('storage/' . @$label_type->img) }}"
                                    style="width: 100px;height: 100px">
                            @endif
                        </td>
                    </tr>
                @endif
            </table>
        </td>

    </tr>
@endif
@if ($order_detail->type == 3)
    @php

        $first = json_decode($order_detail->first);
        $glass = json_decode($order_detail->glass) ?? [];
        $extra_finishes = json_decode($order_detail->extra_finishes);
    @endphp
    <tr>
        <td colspan="5">
            <table class="tablenew">
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Material:</p>
                    </td>
                    <td colspan="4"><input type="text"
                            value="{{ @$data->order_takingDetail[0]->material->product_name }}" class="form-control"
                            id=""
                            style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                    </td>
                </tr>


                <tr>
                    <td colspan="5">
                        <table class="processing-split" width="100%" style="width:100%;table-layout:fixed;">
                            <tr>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 8px 3px 0;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Finishes</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">{{ implode(',', $glass) }}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td width="50%" style="width:50%;vertical-align:top;padding:3px 0 3px 8px;">
                                    <table width="100%" style="width:100%;table-layout:fixed;">
                                        <tr>
                                            <td width="110" style="width:110px;vertical-align:middle;">
                                                <h6 class="bg-gray proc-pill"
                                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                                    Extra Finishes</h6>
                                            </td>
                                            <td style="vertical-align:middle;word-wrap:break-word;white-space:normal;">
                                                <span class="proc-val">
                                                    @if (is_array($extra_finishes))
                                                        {{ implode(',', $extra_finishes) }}
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Processing Color:</p>
                    </td>
                    @if (isset($first))
                        <td colspan="2">{{ implode(',', $first) }}</td>
                    @else
                        <td colspan="2"></td>
                    @endif
                </tr>
                {{--                @dd($order_detail->label_type) --}}

                @if (@$order_detail->label_type == 2 || @$order_detail->label_type == 3)
                @else
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Direction:</p>
                        </td>
                        @php
                            $direction = $order_detail->direction;
                            if (is_numeric($direction)) {
                                $direction = (int) $direction;
                            } else {
                                $direction = (string) $direction;
                            }
                        @endphp
                        @if (is_int($direction))
                            @php
                                $label_type = App\QueryDirection::where('id', $direction)->first();
                            @endphp
                        @else
                            @php
                                $label_type = App\QueryDirection::where('value', $direction)->first();
                            @endphp
                        @endif
                        {{--                        @dd($direction,$order_detail->direction,$label_type) --}}

                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{ @$label_type->value ?? $order_detail->direction }}
                            </div>
                        </td>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Core Dia:</p>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{ $order_detail->core_dia }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                No of Label Per Roll</p>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{ @$order_detail->no_of_label_per_roll }}
                            </div>
                        </td>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Maximum Rol Dia:</p>
                        </td>
                        <td colspan="2">
                            <div class="row" style="margin-left: 10px">
                                {{ @$order_detail->maximum_roll_dia }}
                            </div>
                        </td>
                    </tr>
                    @php $colspan = $order_detail->image == 232 ? 2 : 5; @endphp

                    <tr>

                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Direction:</p>
                        </td>
                        <td colspan="{{ $colspan }}">
                            <img src="https://erp.print247.us/storage/{{ @$label_type->img }}"
                                style="width: 100px;height: 100px">
                        </td>
                        @if ($order_detail->image == 232)
                            @php

                                $finishings = @$order_detail->all_finishing ?? [];
                                $layersFinishFound = array_filter($finishings, function ($finish) {
                                    return $finish->finishing_id == 287;
                                });
                                $noOfLayers = count($layersFinishFound) ? reset($layersFinishFound)->value : null;
                            @endphp


                            <td colspan="1">
                                <h6 class="bg-gray"
                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                    No of Layers:</p>
                            </td>
                            <td colspan="2">
                                <div class="row" style="margin-left: 10px">
                                    {{ @$noOfLayers }}
                                </div>
                            </td>
                        @endif
                    </tr>
                @endif
                @if (@$order_detail->label_type)
                    @php
                        $label_type = App\LabelType::find($order_detail->label_type);
                    @endphp
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Query Img:</p>
                        </td>
                        <td colspan="5">
                            <img src="https://erp.print247.us/storage/{{ @$label_type->image }}"
                                style="width: 100px;height: 100px">
                        </td>
                    </tr>
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Query Name:</p>
                        </td>
                        <td colspan="5">
                            {{ @$label_type->name }}
                        </td>
                    </tr>
                @else
                @endif

            </table>
        </td>

    </tr>

@endif
@if ($order_detail->type == 4)
    @php

        $first = json_decode(@$order_detail->first);
        $glass = json_decode(@$order_detail->glass);
        $bossing = json_decode(@$order_detail->bossing);
        $cut = json_decode(@$order_detail->cut);

        $pasting = json_decode(@$order_detail->pasting);
        $extra_finishes = json_decode(@$order_detail->extra_finishes);
    @endphp


    <tr>
        <td colspan="5">
            <table class="tablenew">

                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Material:</p>
                    </td>
                    <td colspan="4"><input type="text"
                            value="{{ @$data->order_takingDetail[0]->material->product_name }}" class="form-control"
                            id=""
                            style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Processing Colors:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (isset($first))
                                {{ implode(',', $first) }}
                            @else
                                No Processing Colors
                            @endif
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Finishes:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (isset($glass))
                                {{ implode(',', $glass) }}
                            @else
                                No Finishes
                            @endif

                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Extra Finishes:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (is_array($cut))
                                {{ implode(',', $cut) }}
                            @endif
                            @if (is_array($bossing))
                                {{ implode(',', $bossing) }}
                            @endif
                            @if (is_array($extra_finishes))
                                {{ implode(',', $extra_finishes) }}
                            @endif
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="1">
                        <h6 class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                            Standard Process:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (is_array($pasting))
                                {{ implode(',', $pasting) }}
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

@endif
{{-- @dd($data,$order_detail) --}}
@if (
    $order_detail->type == 6 ||
        $order_detail->type == 7 ||
        $order_detail->type == 8 ||
        $order_detail->type == 9 ||
        $order_detail->type == 10)
    @php

        $first = json_decode(@$order_detail->first);
        $glass = json_decode(@$order_detail->glass);
        $bossing = json_decode(@$order_detail->bossing);
        $cut = json_decode(@$order_detail->cut);

        $pasting = json_decode(@$order_detail->pasting);
        $extra_finishes = json_decode(@$order_detail->extra_finishes);
    @endphp
    {{--    @dd($order_detail) --}}

    {{-- @dd($order_detail->cut) --}}
    <tr>
        <td colspan="5">
            <table class="tablenew">
                @if (@$data->order_takingDetail[0]->material->product_name)
                    <tr>
                        <td colspan="1">
                            <h6 class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                Material:</p>
                        </td>
                        <td colspan="4"><input type="text"
                                value="{{ @$data->order_takingDetail[0]->material->product_name }}"
                                class="form-control" id=""
                                style="width:140%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                        </td>
                    </tr>
                @endif
                <tr>
                    <td colspan="1">
                        <p class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Finishes:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (is_array($cut))
                                {{ implode(',', $cut) }}
                            @else
                                {{ $order_detail->cut ?? '' }}
                            @endif
                            @if (is_array($bossing))
                                {{ implode(',', $bossing) }}
                            @else
                                {{ $order_detail->bossing ?? '' }}
                            @endif
                            @if (is_array($extra_finishes))
                                {{ implode(',', $extra_finishes) }}
                            @endif
                            @if (is_array($glass))
                                {{ implode(',', $glass) }}
                            @endif
                            @if (is_array($first))
                                {{ implode(',', $first) }}
                            @endif
                            @if (is_array($pasting))
                                {{ implode(',', $pasting) }}
                            @endif

                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
@endif
@if ($order_detail->type == 9)
    @php

        $first = json_decode(@$order_detail->first);
        $glass = json_decode(@$order_detail->glass);
        $bossing = json_decode(@$order_detail->bossing);
        $cut = json_decode(@$order_detail->cut);

        $pasting = json_decode(@$order_detail->pasting);
        $extra_finishes = json_decode(@$order_detail->extra_finishes);
    @endphp

    {{-- @dd($order_detail->cut) --}}
    <tr>
        <td colspan="5">
            <table class="tablenew">


                <tr>
                    <td colspan="1">
                        <p class="bg-gray"
                            style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                            Size:</p>
                    </td>
                    <td colspan="2">
                        <div class="row" style="margin-left: 10px">
                            @if (is_array($cut))
                                {{ implode(',', $cut) }}
                            @else
                                {{ $order_detail->cut }}
                            @endif
                            @if (is_array($bossing))
                                {{ implode(',', $bossing) }}
                            @else
                                {{ $order_detail->bossing }}
                            @endif
                            @if (is_array($extra_finishes))
                                {{ implode(',', $extra_finishes) }}
                            @endif
                            @if (is_array($glass))
                                {{ implode(',', $glass) }}
                            @endif

                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
@endif

@php

    $pdf = \App\Pdf::find($data->pdf_id);

@endphp

@if (@$order_detail->previous_order_ref != null)
    <tr>
        <td colspan="1">
            <h6 class="bg-gray"
                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                Important</p>
        </td>
        <td colspan="4">
            Color Same as Previous:
            <a href="{{ url('dynamic-order-form/' . $order_detail->previous_order_ref) }}?pdf=3&ref=1"
                style="text-decoration: none">
                {{ @$order_detail->previous_order_ref }}
            </a>
        </td>
    </tr>
@endif
@if (@$pdf)
    <tr>
        <td colspan="1">
            <h6 class="bg-gray"
                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                Source File Link:</h6>
        </td>
        <td colspan="4">
            <a href="{{ url('generate-pdf-link') }}?token={{ @$token }}" target="_blank" class="pdf-source-link"
                style="display: inline-block; padding: 8px 18px; width: auto; text-align: center; border-radius: 0.2rem; margin: 0 0 0 4px; font-weight: bolder; background-color: #dff0d8; color: #337ab7 !important;">
                Click Here!
            </a>
        </td>
    </tr>
@endif
