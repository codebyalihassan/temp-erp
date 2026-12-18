@extends('voyager::master')
@php  @$jobcardss=App\Models\UsOrderPackingList::first(); @endphp
@can('read', @$jobcardss)
    <style>
        table td {
            border-color: black !important;
            border: 1px solid black;
        }

        table tr {
            border-color: black !important;
            border: 1px solid black;
        }

        table th {
            border-color: black;
        }

        table {
            color: black !important;
        }

        body {
            color: black !important;

        }

        p {
            color: black !important;

        }
    </style>

    @section('page_header')
        <P class="page-title" id="page-title1">
            <i class=""></i>
            {{ __('voyager::generic.viewing') }}

            <a href="{{ url("admin/us-order-packing-lists/{$packing_list->id}/print_view") }}" class="btn btn-info customBtn">
                <span class="glyphicon glyphicon-pencil"></span>&nbsp;
                {{ __('Print') }}
            </a>


            <script>
                function myFunction() {
                    $('.info').show();
                    $('.special_req').show();
                    $('.br').show();
                    $('.infowithoutloop').hide();
                    $('.real_reqdiv').hide();
                    window.print();
                    $('.info').hide();
                    $('.special_req').hide();
                    $('.br').hide();
                    $('.infowithoutloop').show();
                    $('.real_reqdiv').show();
                }
            </script>
            @php
                $company_id = @$packing_list->customer->company_id ?? 1;
                $company = \App\Models\BusinessCompany::find($company_id);
                $logoImagePath = Storage::disk('public')->url($company->logo);
            @endphp
            {!! showColorWingTag($company_id) !!}


        </P>

    @stop

    @section('content')
        <script src="https://cdn.tailwindcss.com"></script>



        <div class="page-content read container">
            <div class="col-md-1"></div>

            <div class="col-md-10">
                <div class="panel">
                    <div class="panel-body">
                        <div class="w-[95%] m-auto ">
                            <div class="flex justify-between items-center pt-[20px]" style="border: none">
                                <div>
                                    <img class="w-[150px]" src="{{ $logoImagePath }}" alt="" />
                                </div>
                                <div class="text-[14px]">
                                    <p><span class="font-bold">PACKING Number #</span> {{ $packing_list->packing_ref }}</p>
                                </div>
                            </div>

                            <div class="flex justify-center gap-[20px] mt-[26px] text-[14px]" style="border: none">
                                <div
                                    class="divide-x bg-[#FCFCFC] border border-black w-[150px] items-center flex rounded-md shadow-md">
                                    <p class="p-2 font-bold text-[10px]">Date</p>

                                    <p class="p-2 text-[10px]">{{ $packing_list->date }}</p>
                                </div>
                                <div
                                    class="divide-x bg-[#FCFCFC] border border-black w-[150px] items-center flex rounded-md shadow-md">
                                    <p class="p-2 font-bold text-[10px]">Ship Via</p>

                                    <p class="p-2 text-[10px]">{{ $packing_list->ship_via }}</p>
                                </div>
                            </div>

                            <div class="flex justify-between mt-[15px] text-[10px]" style="border: none">
                                <div class="text-[10px]">
                                    <p>
                                        <span class="font-bold text-[10px]">Customer Name: </span>
                                        {{ $packing_list->customer->company_name }}
                                    </p>
                                </div>
                                <div class="flex gap-5" style="border: none">
                                    <div>
                                        <p><span class="font-bold">Total Carton:</span> {{ $total_ctn }}</p>
                                    </div>
                                    <div>
                                        <p><span class="font-bold">Total Weight:</span> {{ $total_weight }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col" style="border: none">
                                <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                                    <div class="py-3 inline-block min-w-full sm:px-6 lg:px-8">
                                        <div class="overflow-hidden">
                                            <table class="min-w-full border text-center">
                                                @php

                                                    $rowcount = 1;
                                                @endphp
                                                @foreach ($packing_list->packingDetail as $key => $dt)
                                                    @php
                                                        $new = 0;
                                                    @endphp
                                                    {{--                        @dd($dt->no_of_ctn) --}}
                                                    @while ($new < $dt->no_of_ctn)
                                                        <thead class="border-b font-bold">
                                                            <tr style="background: #ebebeb">
                                                                <th scope="col"
                                                                    class="text-[14px] px-2 text-center h-[25px] border-r">
                                                                    Item #
                                                                </th>
                                                                <th scope="col"
                                                                    class="text-[14px] px-2 py-1 whitespace-nowrap border-r ">
                                                                    <div class="flex justify-between w-full items-center"
                                                                        style="border: none">
                                                                        Product Name
                                                                        <div class="flex w-[80%] justify-between"
                                                                            style="border: none">
                                                                            <div class="flex" style="border: none">
                                                                                <div
                                                                                    class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm  ">
                                                                                    <p class="p-1 font-bold text-[7px]">crtn #
                                                                                    </p>

                                                                                    <p class="p-1 text-[7px]">
                                                                                        {{ $rowcount }}</p>
                                                                                </div>
                                                                                <div
                                                                                    class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm  ml-[8px]">
                                                                                    <p class="p-1 font-bold text-[7px]">DIM #
                                                                                    </p>

                                                                                    <p class="p-1 text-[7px]">
                                                                                        {{ $dt->dimsL }} *
                                                                                        {{ $dt->dimsW }} *
                                                                                        {{ $dt->dimsH }}</p>
                                                                                </div>
                                                                            </div>
                                                                            <div class="flex justify-between"
                                                                                style="border: none">
                                                                                <div
                                                                                    class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm ">
                                                                                    <p class="p-1 font-bold text-[7px]">Total
                                                                                        Quantity </p>

                                                                                    <p class="p-1 text-[7px]">
                                                                                        {{ $dt->qtytotal }}</p>
                                                                                </div>
                                                                                <div
                                                                                    class="divide-x bg-[#FCFCFC] border-[0.5px] border-black items-center flex rounded-[3px] shadow-sm ml-[8px]">
                                                                                    <p class="p-1 font-bold text-[7px]">Weight
                                                                                    </p>

                                                                                    <p class="p-1 text-[7px]">
                                                                                        {{ $dt->wt_per_ctn }}</p>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </th>
                                                                <th scope="col" class="text-[14px] text-center px-2 py-1">Qty
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="">
                                                            @foreach ($dt->commodity as $key2 => $single)
                                                                <tr class="border-b ">
                                                                    <td
                                                                        class="px-2  h-[23px] whitespace-nowrap text-center text-[10px] border-r">
                                                                        {{ $key2 + 1 }}
                                                                    </td>
                                                                    <td
                                                                        class="text-[10px] px-2 h-[23px] whitespace-nowrap text-left border-r">
                                                                        {{ $single }}
                                                                    </td>
                                                                    <td class="text-[10px] px-2 h-[23px] whitespace-nowrap">
                                                                        {{ $dt->qty[$key2] }}
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                        @php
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
                            @if (checkUserRoles('admin', 'supervisor','logistic','accountant','colorwing-manager') && in_array($packing_list->inv_status, [0, 1, 3]))
                                <button dataid2="{{ $packing_list->id }}"
                                    class="btn btn-success pull-right customBtn deleteCustom2"
                                    style="text-decoration: none; font-size: 12px;padding: 5px 7px;margin-right: 20px;margin-right: 13px">
                                    <span>Approve</span>
                                </button>
                                <button dataid="{{ $packing_list->id }}"
                                    class="btn btn-danger pull-right customBtn deleteCustom"
                                    style="margin-right: 7px;text-decoration: none; font-size: 12px;padding: 5px 7px">
                                    <span>Reject</span>
                                </button>
                            @endif





                            <div class="modal fade" id="myModal" role="dialog">
                                <div class="modal-dialog">

                                    <!-- Modal content-->
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                            <h4 class="modal-title" style="text-align: left">&nbsp;Are you sure you want to
                                                Reject this Order ?</h4>
                                        </div>
                                        <div class="modal-footer">

                                            <form action="{{ url('admin/packing-list-approval/' . $packing_list->id) }}"
                                                method="post">
                                                {{ csrf_field() }}
                                                @method('put')
                                                <label style="float: left">Comment</label>
                                                <input type="text" required name="comment" class="form-control">
                                                <br>
                                                <input type="hidden" value="2" name="status">
                                                <input type="hidden" name="deleteid" id="deleteid">
                                                <button type="submit" class="btn btn-default pull-right"
                                                    style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes,
                                                    Reject it!</button>
                                                <button type="button" class="btn btn-default pull-right"
                                                    data-dismiss="modal">Close</button>

                                            </form>
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <div class="modal fade" id="myModal2" role="dialog">
                                <div class="modal-dialog">

                                    <!-- Modal content-->
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                            <h4 class="modal-title" style="text-align: left">&nbsp;Are you sure you want to
                                                Approve this Order ?</h4>
                                        </div>
                                        <div class="modal-footer">

                                            <form action="{{ url('admin/packing-list-approval/' . $packing_list->id) }}"
                                                method="post">
                                                {{ csrf_field() }}
                                                @method('put')

                                                <br>
                                                <input type="hidden" value="1" name="status">
                                                <input type="hidden" name="deleteid" id="deleteid2">
                                                <button type="submit" class="btn btn-success pull-right"
                                                    style="background-color:green ; color:#fff; border-color:#FA2A00;">Yes,
                                                    Approve it!</button>
                                                <button type="button" class="btn btn-default pull-right"
                                                    data-dismiss="modal">Close</button>

                                            </form>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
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
        $(document).ready(function() {
            $('.deleteCustom').click(function() {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
    </script>

    <script>
        $(document).ready(function() {
            $('.approveCustom').click(function() {
                var id = $(this).attr('dataid');
                $('#approveid').val(id);
                $('#myModalapp').modal('show');
            });
        })
    </script>
    <script>
        $(document).ready(function() {
            $('.side-body').multilingual();
        });
        $('#pnclr').click(function() {

            if ($(this).prop("checked") == true) {
                var html = '';
                html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                html +=
                    '<input type="text" name="color" class="form-control m-input" placeholder="Enter Colour" autocomplete="off">';
                html += '</div>';

                $('#pantonclr').append(html);
            } else {
                $("#pantonclr").empty();

            }
        });
        $('#glassuv').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glasslaminated").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#glasslaminated').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#dripoff').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#glasslaminated").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#spotglass').click(function() {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#mattlamination').click(function() {
            if ($(this).prop("checked") == true) {

                $("#softtouchlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#softtouchlamination').click(function() {
            if ($(this).prop("checked") == true) {

                $("#mattlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#embossing').click(function() {
            if ($(this).prop("checked") == true) {
                $("#deepembossing").prop("checked", false);
            }

        });
        $('#deepembossing').click(function() {
            if ($(this).prop("checked") == true) {
                $("#embossing").prop("checked", false);
            }

        });
        $('#diecutting').click(function() {
            if ($(this).prop("checked") == true) {
                $("#gallutation").prop("checked", false);
            }

        });
        $('#gallutation').click(function() {
            if ($(this).prop("checked") == true) {
                $("#diecutting").prop("checked", false);
            }

        });
    </script>
    <script src="{{ voyager_asset('js/multilingual.js') }}"></script>

    <script>
        var deleteFormAction;
        $('.delete').on('click', function(e) {
            var form = $('#delete_form')[0];

            if (!deleteFormAction) {
                // Save form action initial value
                deleteFormAction = form.action;
            }

            form.action = deleteFormAction.match(/\/[0-9]+$/) ?
                deleteFormAction.replace(/([0-9]+$)/, $(this).data('id')) :
                deleteFormAction + '/' + $(this).data('id');

            $('#delete_modal').modal('show');
        });
    </script>
    <script>
        $('.deleteCustom2').click(function() {
            var id2 = $(this).attr('dataid2');
            $('#deleteid2').val(id2);
            $('#myModal2').modal('show');
        });
    </script>
    <script>
        $('.deleteCustom').click(function() {
            var id = $(this).attr('dataid');
            $('#deleteid').val(id);
            $('#myModal').modal('show');
        });
    </script>
@stop
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
</style>

<body>
</body>

</html>
