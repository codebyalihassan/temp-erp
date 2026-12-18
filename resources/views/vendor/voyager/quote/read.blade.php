@extends('voyager::master')
@php  @$jobcardss=App\Models\OrderPrint247::first(); @endphp
@can('read',@$jobcardss)


@section('page_header')
    <P class="page-title" id="page-title1">
        <i class=""></i>
        {{--{{ __('voyager::generic.viewing') }}--}}
{{--@if($data_taking->new_status>=2)--}}
{{--        <a href="{{url('#')}}" onclick="myFunction()" id="butn" class="btn btn-info customBtn">--}}
{{--            <span class="glyphicon glyphicon-pencil"></span>&nbsp;--}}
{{--            {{ __('Print') }}--}}
{{--        </a>--}}

{{--@endif--}}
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


    </P>

@stop

@section('content')

    <div class="page-content read container">
        <div class="col-md-1"></div>

        <div class="col-md-10">
            <div class="panel panel-bordered">

<div class="panel-body">
    <!doctype html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body>
    <!-- <div class="h-[100vh] flex justify-center items-center"> -->

    <div class="border-[0.5] border border-[#008bbf] max-w-[510px] m-auto rounded-[10px]  h-auto pb-10   mt-10 relative ">
        <div class='bg-[#ecf8fd] w-[100%] h-[72px] rounded-t-[10px] items-center content-center flex' style="border: none">
            <div class='container flex justify-between md:px-6 px-2 items-center' style="border: none">
                <a href="https://print247.us/"> <img class='md:w-[200px] sm:w-[150px] w-[100px] ' style="margin-left: -40px" src="https://print247.us/wp-content/uploads/2023/01/Print247-Logo.png" alt="" /></a>
                <a href="https://print247.us/quote.html">  <button class=" py-1 px-2 md:px-6 md:py-2 bg-[#008BBF] text-[12px] md:text-[16px] text-white rounded-[20px] font-bold ">Get a New Quote</button></a>
            </div>
        </div>
        <div class="border-[#008bbf] border-1 border blur-[0.8px]"></div>
        <p class='text-[#008bbf] text-center font-medium sm:text-[22px] md:text-[30px] font-bold italic text-[20px] mt-3  py-3 px-1'>Quote Detail</p>
        <div class='flex pt-3 pb-5 ml-[20px] items-center ' style="border: none">
            <div class='h-[180px]'>
                @if($data->type=="Mylar Bag")
                <img class='w-[180px] ' src="http://quote.print247.us/images/lerbag.png" alt="" />
                @elseif($data->type=="Label & Stickers")
                    <img class='w-[180px] ' src="http://quote.print247.us/images/sticker.png" alt="" />
                @elseif($data->type=="Boxes")
                    <img class='w-[180px] ' src="http://quote.print247.us/images/boxes.png" alt="" />
                @endif
            </div>
            <div>
                <p class='text-[#008BBF] font-medium text-[22px] md:text-[30px]'>Myler bag</p>
            </div>
        </div>
        <div style="margin-bottom: 35px">
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">Product :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->type}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">Product Style :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->subtype}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]"> Print Material :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->print_material}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">Dimension :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->dimension}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">Quantity :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->total_qty}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">No. of Design :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->artwork}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">Embellishment :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->embellishment}}  </p>
            </div>
        </div>
        <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
            <div class='items-center flex ' style="border: none;">
                <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">Barrier Material :</label>
            </div>
            <div class='items-center flex ' style="border: none">
                <p class='sm:text-[15px] text-[12px] '>{{$data->barrier_material}}  </p>
            </div>
        </div>
@php

$order=json_decode($data->json);
@endphp
@if($order)

    @foreach($order as $key=>$ord)

                    <div class='flex sm:px-10 px-5 pt-2 md:py-3  ' style="border: none">
                        <div class='items-center flex ' style="border: none;">
                            <input type="checkbox" style="margin-top: -4px" checked={true} class=" text-blue-600 rounded cursor-pointer" />
                            <label for="bordered-checkbox-2" class=" ml-2 text-sm font-medium sm:text-[22px] text-[16px] mr-4 text-[#008bbf]">{{$key}} :</label>
                        </div>
                        <div class='items-center flex ' style="border: none">
                            <p class='sm:text-[15px] text-[12px] '>{{$ord}}  </p>
                        </div>
                    </div>
    @endforeach
    @endif

        </div>


        <div class="bottom-0 fixed absolute border-t w-full rounded-b-[8px] text-center text-[#008bbf] py-1 border-[#008bbf]  bg-[#ecf8fd]  " style="margin-top: 20px">
            <p class="font-semibold">  Thank you!</p>
        </div>

    </div>
    <!-- </div> -->

    </body>
    </html>
</div>
            </div>
        </div>
    </div>







    {{-- Single delete modal --}}

    </div><!-- /.modal -->






    {{--    <div class="container" style="margin-top: 25px">--}}
    {{--        <div class="row">--}}
    {{--            <div class="col-md-12">--}}
    {{--                <div class="btn-toolbar">--}}
    {{--                    @if(Auth::user()->hasRole('ceo'))--}}
    {{--                        <button dataid="{{@$jobcard->id}}" id="butna1" class="btn btn-danger customBtn deleteCustom" >--}}
    {{--                            <i class="voyager-trash"></i> <span>Delete</span>--}}
    {{--                        </button>--}}
    {{--                    @elseif(Auth::user()->hasRole('admin'))--}}
    {{--                        <button dataid="{{@$jobcard->id}}" id="butna1" class="btn btn-danger customBtn deleteCustom" >--}}
    {{--                            <i class="voyager-trash"></i> <span>Delete</span>--}}
    {{--                        </button>--}}
    {{--                    @endif--}}
    {{--                    <div class="modal fade" id="myModal" role="dialog">--}}
    {{--                        <div class="modal-dialog">--}}

    {{--                            <!-- Modal content-->--}}
    {{--                            <div class="modal-content">--}}
    {{--                                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">--}}
    {{--                                    <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
    {{--                                    <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Event ?</h4>--}}
    {{--                                </div>--}}
    {{--                                <div class="modal-footer">--}}

    {{--                                    <form action="{{url('admin/job-cards/destroy')}}" method="post">--}}
    {{--                                        {{csrf_field()}}--}}
    {{--                                        {{method_field('DELETE')}}--}}
    {{--                                        <input type="hidden" name="deleteid" id="deleteid">--}}
    {{--                                        <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>--}}
    {{--                                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>--}}

    {{--                                    </form>--}}
    {{--                                </div>--}}
    {{--                            </div>--}}

    {{--                        </div>--}}
    {{--                    </div>--}}
    {{--                    @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('ceo') || Auth::user()->hasRole('marketing') )--}}
    {{--                        <a href='{{url("admin/job-cards/{@$jobcard->id}/edit")}}' id="butna2" class="btn btn-primary des" >--}}
    {{--                            <i class="voyager-edit"></i><span>Edit</span>--}}
    {{--                        </a>--}}
    {{--                    @endif--}}
    {{--                    @if(Auth::user()->hasRole('ceo'))--}}
    {{--                        <button dataid="{{@$jobcard->id}}" class="btn btn-warning customBtn approveCustom" >--}}
    {{--                            <i class="voyager-upload"></i> <span>Approval Required</span>--}}
    {{--                        </button>--}}

    {{--                        <div class="modal fade" id="myModalapp" role="dialog">--}}
    {{--                            <div class="modal-dialog">--}}

    {{--                                <!-- Modal content-->--}}
    {{--                                <div class="modal-content">--}}
    {{--                                    <div class="modal-header" style="background-color:#f39c12;color:#fff;">--}}
    {{--                                        <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
    {{--                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-upload"></i>&nbsp;Are you sure you want to Approve this?</h4>--}}
    {{--                                    </div>--}}
    {{--                                    <div class="modal-footer">--}}
    {{--                                        @if(@$jobcard->is_active == 0 )--}}
    {{--                                            <form action="{{url('admin/activation/activate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('patch')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Approve it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @else--}}
    {{--                                            <form action="{{url('admin/activation/deactivate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('PUT')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Delete it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @endif--}}
    {{--                                    </div>--}}
    {{--                                </div>--}}

    {{--                            </div>--}}
    {{--                        </div>--}}
    {{--                    @elseif(Auth::user()->hasRole('admin'))--}}

    {{--                        <button dataid="{{@$jobcard->id}}" class="btn btn-warning customBtn approveCustom" >--}}
    {{--                            <i class="voyager-upload"></i> <span>Approval Required</span>--}}
    {{--                        </button>--}}

    {{--                        <div class="modal fade" id="myModalapp" role="dialog">--}}
    {{--                            <div class="modal-dialog">--}}

    {{--                                <!-- Modal content-->--}}
    {{--                                <div class="modal-content">--}}
    {{--                                    <div class="modal-header" style="background-color:#f39c12;color:#fff;">--}}
    {{--                                        <button type="button" class="close" data-dismiss="modal">&times;</button>--}}
    {{--                                        <h4 class="modal-title" style="text-align: left"><i class="voyager-upload"></i>&nbsp;Are you sure you want to Approve this?</h4>--}}
    {{--                                    </div>--}}
    {{--                                    <div class="modal-footer">--}}
    {{--                                        @if(@$jobcard->is_active == 0 )--}}
    {{--                                            <form action="{{url('admin/activation/activate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('patch')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Approve it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @else--}}
    {{--                                            <form action="{{url('admin/activation/deactivate')}}" method="post">--}}
    {{--                                                {{csrf_field()}}--}}
    {{--                                                {{method_field('PUT')}}--}}
    {{--                                                <input type="hidden" name="approveid" id="approveid">--}}
    {{--                                                <button type="submit" class="btn pull-right btn-default" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Yes, Delete it!</button>--}}
    {{--                                                <button type="button" class="btn pull-right btn-default" data-dismiss="modal" >Close</button>--}}

    {{--                                            </form>--}}
    {{--                                        @endif--}}
    {{--                                    </div>--}}
    {{--                                </div>--}}

    {{--                            </div>--}}
    {{--                        </div>--}}

    {{--                    @endif--}}
    {{--                </div>--}}
    {{--            </div>--}}
    {{--        </div>--}}

    {{--    </div>--}}
    <style>
        .form-control1 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-control12 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            /*padding: 9px 1px 1px 14px;*/
            /*padding: .375rem .75rem;*/
            font-size: 2rem;
            line-height: 1;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
        .form-control1a {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            /*background-color:  rgb(240, 240, 240)!important;-webkit-print-color-adjust: exact;*/
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control2 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 5px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .order_detail {
            margin-top: -4px;
            text-align: center;
            font-weight: bold;
        }

        .form-controlchk {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 3px 1px 1px 4px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-fullcol {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-right: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-last {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 9px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-last1 {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 5px 1px 1px 14px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control-bottom2 {
            display: block;
            width: 100%;
            height: calc(7.5cm + 11px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .textfont {
            font-size: 15px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontchk {
            font-size: 9px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontchk12 {
            font-size: 12px;
            margin: 0px;
            font-weight: 700;
        }
        .textfontremark {
            padding: 9px 5px 2px 3px;
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .textfontremarknew {
            padding: 0px;
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .simplefont {
            font-weight: bold;
        }

        .textfontchk1 {
            font-size: 18px;
            font-weight: 600;

        }

        .textcustomer {
            font-size: 11px;
            margin: 0px;
            font-weight: 700;
        }

        .form_customer {
            display: block;
            width: 100%;
            height: calc(2.25rem + 11px);
            padding: 5px 1px 1px 14px;
            /* padding: .375rem .75rem; */
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: white;
            background-clip: padding-box;
            border: 2px solid;
            border-bottom: 0px;
            border-right: 0px;
            /* border-radius: .25rem; */
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }
    </style>
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
    </script>

    <script>
        $(document).ready(function () {
            $('.approveCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#approveid').val(id);
                $('#myModalapp').modal('show');
            });
        })
    </script>
    <script>
        $(document).ready(function () {
            $('.side-body').multilingual();
        });
        $('#pnclr').click(function () {

            if ($(this).prop("checked") == true) {
                var html = '';
                html += '<div class="input-group mb-3"><input type="hidden" class="convert_unit_check" value="0">';
                html += '<input type="text" name="color" class="form-control m-input" placeholder="Enter Colour" autocomplete="off">';
                html += '</div>';

                $('#pantonclr').append(html);
            } else {
                $("#pantonclr").empty();

            }
        });
        $('#glassuv').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glasslaminated").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#glasslaminated').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#dripoff').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#spotglass").prop("checked", false);
                $("#glasslaminated").prop("checked", false);
                $("#mattlamination").prop("checked", false);
                $("#softtouchlamination").prop("checked", false);

            }

        });
        $('#spotglass').click(function () {
            if ($(this).prop("checked") == true) {

                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#mattlamination').click(function () {
            if ($(this).prop("checked") == true) {

                $("#softtouchlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#softtouchlamination').click(function () {
            if ($(this).prop("checked") == true) {

                $("#mattlamination").prop("checked", false);
                $("#glassuv").prop("checked", false);
                $("#dripoff").prop("checked", false);
                $("#glasslaminated").prop("checked", false);


            }

        });
        $('#embossing').click(function () {
            if ($(this).prop("checked") == true) {
                $("#deepembossing").prop("checked", false);
            }

        });
        $('#deepembossing').click(function () {
            if ($(this).prop("checked") == true) {
                $("#embossing").prop("checked", false);
            }

        });
        $('#diecutting').click(function () {
            if ($(this).prop("checked") == true) {
                $("#gallutation").prop("checked", false);
            }

        });
        $('#gallutation').click(function () {
            if ($(this).prop("checked") == true) {
                $("#diecutting").prop("checked", false);
            }

        });
    </script>
    <script src="{{ voyager_asset('js/multilingual.js') }}"></script>

    <script>
        var deleteFormAction;
        $('.delete').on('click', function (e) {
            var form = $('#delete_form')[0];

            if (!deleteFormAction) {
                // Save form action initial value
                deleteFormAction = form.action;
            }

            form.action = deleteFormAction.match(/\/[0-9]+$/)
                ? deleteFormAction.replace(/([0-9]+$)/, $(this).data('id'))
                : deleteFormAction + '/' + $(this).data('id');

            $('#delete_modal').modal('show');
        });

    </script>
@stop
