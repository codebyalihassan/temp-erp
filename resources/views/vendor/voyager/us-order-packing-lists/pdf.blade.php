<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<style>
    table td {
        border-color: black;
        border: 1px solid black;
    }
    table tr {
        border-color: black;
        border: 1px solid black;
    }
    table th {
        border-color: black;
    }

    @media print {
        #page {
            margin: 0;
            border: initial;
            border-radius: initial;
            width: initial;
            min-height: initial;
            box-shadow: initial;
            background: initial;
            page-break-after: always;
            /*overflow: hidden;*/
        }
    }

</style>
<body>
    @php
        $company_id = @$packing_list->customer->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);
        $logoImagePath = Storage::disk('public')->url($company->logo);
    @endphp
<div class="w-[95%] m-auto h-[842px]" id="page">
    <div class="flex justify-between items-center pt-[20px]">
        <div>
            <img class="w-[150px]" src="{{$logoImagePath}}" alt="" />
        </div>
        <div class="text-[14px]">
            <p><span class="font-bold">PACKING Number #</span> {{$packing_list->packing_ref}}</p>
        </div>
    </div>

    <div class="flex justify-center gap-[20px] mt-[26px] text-[14px]">
        <div
            class="divide-x bg-[#FCFCFC] border border-black w-[150px] items-center flex rounded-md shadow-md"
        >
            <p class="p-2 font-bold text-[10px]">Date</p>

            <p class="p-2 text-[10px]">{{$packing_list->date}}</p>
        </div>
        <div
            class="divide-x bg-[#FCFCFC] border border-black w-[150px] items-center flex rounded-md shadow-md"
        >
            <p class="p-2 font-bold text-[10px]">Ship Via</p>

            <p class="p-2 text-[10px]">{{$packing_list->ship_via}}</p>
        </div>
    </div>

    <div class="flex justify-between mt-[15px] text-[10px]">
        <div class="text-[14px]">
            <p>
                <span class="font-bold text-[14px]">Customer Name: </span>
                {{$packing_list->customer->company_name}}

            </p>
        </div>
        <div class="flex gap-5">
            <div>
                <p><span class="font-bold">Total Carton:</span> {{$total_ctn}}</p>
            </div>
            <div>
                <p><span class="font-bold">Total Weight:</span> {{$total_weight}}</p>
            </div>
        </div>
    </div>
    <br>
    <div class="flex flex-col" style="margin-top: -14px">
        <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
            <tr class="py-3 inline-block min-w-full sm:px-6 lg:px-8">
                <tr class="overflow-hidden">
                    <table class="min-w-full border text-center">
                        <thead>
                        <tr>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                        </thead>
                        @php

                            $rowcount=1;
$x=0;
                        @endphp
                        @foreach($packing_list->packingDetail as $key=>$dt)
                            @php
                                $new=0;
                            @endphp
                            {{--                        @dd($dt->no_of_ctn)--}}
                            @while($new<$dt->no_of_ctn)

                                <thead class="border-b font-bold">

                                <tr style="background: #ebebeb">
                                    <th scope="col" class="text-[14px] px-2 text-center h-[25px] border-r">
                                        Item #
                                    </th>
                                    <th
                                        scope="col"
                                        class="text-[14px] px-2 py-1 whitespace-nowrap border-r "
                                    >
                                        <div class="flex justify-between w-full items-center" style="border: none">
                                            Product Name
                                            <div class="flex w-[80%] justify-between" style="border: none">
                                                <div class="flex" style="border: none">
                                                    <div
                                                        class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm  "
                                                    >
                                                        <p class="p-1 font-bold text-[7px]">crtn #</p>

                                                        <p class="p-1 text-[7px]">{{$rowcount}}</p>
                                                    </div>
                                                    <div
                                                        class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm  ml-[8px]"
                                                    >
                                                        <p class="p-1 font-bold text-[7px]">DIM #</p>

                                                        <p class="p-1 text-[7px]">{{$dt->dimsL}} * {{$dt->dimsW}} * {{$dt->dimsH}}</p>
                                                    </div>
                                                </div>
                                                <div class="flex justify-between" style="border: none">
                                                    <div
                                                        class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm "
                                                    >
                                                        <p class="p-1 font-bold text-[7px]">Total Quantity </p>

                                                        <p class="p-1 text-[7px]">{{$dt->qtytotal}}</p>
                                                    </div>
                                                    <div
                                                        class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm ml-[8px]"
                                                    >
                                                        <p class="p-1 font-bold text-[7px]">Weight</p>

                                                        <p class="p-1 text-[7px]">{{$dt->wt_per_ctn}}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </th>
                                    <th scope="col" class="text-[14px] text-center px-2 py-1">Qty</th>
                                </tr>
                                </thead>
                                <tbody class="">
                                @foreach($dt->commodity as $key2=>$single)
                                    @if($x>20)
  <tr class="border-b" style="page-break-before: always;"></tr>
{{--  <tr class="border-b" style="page-break-after: always;">ssssssssssss</tr>--}}
                                        @php
                                            $x=0;
@endphp
@endif
                                            <tr class="border-b ">
                                                <td
                                                    class="px-2  h-[23px] whitespace-nowrap text-center text-[10px] border-r"
                                                >
                                                    {{$key2+1}}
                                                </td>
                                                <td
                                                    class="text-[10px] px-2 h-[23px] whitespace-nowrap text-left border-r"
                                                >
                                                    {{$single}}
                                                </td>
                                                <td class="text-[10px] px-2 h-[23px] whitespace-nowrap">
                                                    {{$dt->qty[$key2]}}
                                                </td>
                                            </tr>
                                            @php
                                            $x++;
                                @endphp
                                @endforeach
                                </tbody>
                                @php
                                    $x++;
                                      $new++;
                                   $rowcount++;
                                @endphp
                            @endwhile
                        @endforeach


                    </table>

                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<script src="https://code.jquery.com/jquery-3.6.1.js"></script>
<script type="text/javascript">
    $(window).on('load',function() {
        window.print();
    });
</script>

