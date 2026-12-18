@extends('voyager::master')
@php  $bfExp=App\Models\GeneralExpense::first(); @endphp
@can('add',$bfExp)
    {{--@section('page_title', __('voyager::generic.viewing').' '.$dataType->display_name_plural)--}}
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        tfoot input {
            width: 100%;
            padding: 3px;
            box-sizing: border-box;
        }
        .dropbtn {
            background-color: #4CAF50;
            color: white;
            padding: 16px;
            font-size: 16px;
            border: none;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #f1f1f1;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
        }

        .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        .dropdown-content a:hover {background-color: #ddd;}

        .dropdown:hover .dropdown-content {display: block;}


        .dropdown:hover .dropbtn {background-color: #3e8e41;}

        /*tfoot input {*/
        /*    width: 100%;*/
        /*    padding: 3px;*/
        /*    box-sizing: border-box;*/
        /*}*/

    </style>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">

@stop
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-4" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-receipt"></i>
                    Search General Expense
                </p>




            </div>
            <form action="{{url('admin/search_general_expense/')}}" method="post">
                @csrf

                <div class="col-md-4" style="margin-top: 20px">

                    <label style="font-weight: bold">Select Expense Head</label>

                    <select name="expense_head_id" class="form-control select2">

                        <option>Select One</option>
                        <option @if(@$expense_head_id == -1) selected @endif  value="-1">All</option>

                    @foreach($ExpenseHead as $key=>$expense)
                            <option @if(@$expense_head_id == $expense->account) selected @endif value="{{$expense->account}}">{{$expense->expense_name}}-{{$expense->account}}</option>
                        @endforeach

                    </select>

                </div>

                <div class="col-md-1">
                    <button type="submit" class="btn btn-success expense_btn" id="expense_btn" style="margin-top: 45px;"> Search</button>

                </div>
            </form>
            <div class="col-md-3" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>




        {{--@include('voyager::partials.bulk-delete')--}}

        {{--<a href="" class="btn btn-primary">--}}
        {{--<i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span>--}}
        {{--</a>--}}

        {{--@include('voyager::multilingual.language-selector')--}}
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-2"></div>
            <div class="col-md-8">

                <div class="panel panel-bordered">
                    {{--                    @foreach($in as $ins)--}}
                    {{--                        <p style="font-weight: bold;font-size: xx-large;text-align: center;color: red;line-height: 0;margin-top: 40px;">Total Expense: USD. {{$ins->total_in}}{{'.00'}}</p>--}}
                    {{--                    @endforeach--}}
                    {{--                    <p style="font-weight: bold;font-size: xx-large;text-align: center;color: red;line-height: 0;margin-top: 40px;">Dated: {{date('d-M-Y',strtotime($bfes->created_at))}}</p>--}}
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>
                        <h3 style="text-align: center;color: red;font-weight: bold;">Total Expense : @if(@count(@$daywise_exp)>0) {{@$daywise_exp->sum('amount')}} $ @endif</h3>


                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th>
                                        Expense Voucher#
                                    </th>

                                    <th>
                                        Account
                                    </th>

                                    <th>
                                        Expense head
                                    </th>
                                    <th>
                                        Narrations
                                        <input type="text" id="column0_search" value="">
                                    </th>
                                    <th>
                                        Expense Amount
                                    </th>
                                    <th style="width: 110px">
                                        Supporting Image
                                    </th>

                                    <th style="width: 110px">
                                        Date
                                    </th>


                                    {{--<th class="actions text-right" style="width: 13%;">{{ __('voyager::generic.actions') }}</th>--}}
                                </tr>
                                </thead>
                                <tbody>

                                @if(@count(@$daywise_exp)>0)
                                    @foreach(@$daywise_exp as $lfe)
                                        @if($expense_head_id==-1)
                                            <tr id="myTable">


                                                <td>
                                                    @php
                                                        $id = (int) $lfe-> general_expense_id;

                                                    @endphp

                                                    <h4></h4>
                                                </td>


                                                <td>
                                                    {{@$lfe->expense_id}}
                                                </td>
                                                <td>
                                                    {{@$lfe->expense_name}}
                                                </td>

                                                <td>

                                                </td>
                                                <td>
                                                    <p style="font-weight: bold;">USD {{number_format("$lfe->amount",2)}}</p>
                                                </td>
                                                <td>

                                                </td>
                                                <td>
                                                    <span style="font-weight: bold;"></span>
                                                </td>




                                            </tr>

                                        @else
                                        <tr id="myTable">


                                            <td>
                                                @php
                                                    $id = (int) $lfe-> general_expense_id;

                                                @endphp

                                                <h4>GE-{{sprintf('%03d',$id)}}-{{sprintf('%02d',$lfe->id)}}</h4>
                                            </td>


                                            <td>
                                                {{@$lfe->expense_id}}
                                            </td>
                                            <td>
                                                {{@$lfe->expense_name}}
                                            </td>

                                            <td>
                                                {{$lfe->narration}}
                                            </td>
                                            <td>
                                                <p style="font-weight: bold;">USD.&nbsp&nbsp{{number_format("$lfe->amount",2)}}</p>
                                            </td>
                                            <td>



                                                <a href="#gardenImage" onclick="controlmodal(this)" data-id="
{{--                                                @if($lfe->type=='storage')--}}
                                                {{asset('images/'.$lfe->image)}}
{{--                                                @endif--}}
{{--                                                @if($lfe->type=='firebase')--}}
{{--                                                {{$lfe->image}}--}}
{{--                                                @endif--}}
                                                    "class="openImageDialog thumbnail btn btn-info" style="width: 80%;text-decoration: none;padding: 5px 2px 5px 3px;font-size: 12px;" data-toggle="modal">
                                                    <span>View Document</span>
                                                </a>
                                                <div class="modal fade" id="gardenImage" tabindex="-1" role="dialog" aria-labelledby="gardenImageLabel">
                                                    <div class="modal-dialog modal-lg" role="document">
                                                        <div class="modal-content" style="width: 70%;height: 500px;margin-left: 16%;">
                                                            <div class="modal-body">
                                                                <img src="{{asset("load/loader.gif")}}" class="loader" style="padding: 15%; padding-left: 32% ">
                                                                <img id="myImage" class="img-responsive myImage " src="" alt="" style="width: auto;height: 387px; display: none">
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-danger center-block" data-dismiss="modal">close</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>


                                            </td>
                                            <td>
                                                <span style="font-weight: bold;"> {{($lfe->created_at->format('d-M-Y'))}}</span>
                                            </td>




                                        </tr>
                                        @endif
                                    @endforeach
                                @endif
                                </tbody>
                                <tfoot>
                                <tr>


                                    <th>
                                        Expense Voucher#
                                    </th>

                                    <th>
                                        Account
                                    </th>

                                    <th>
                                        Expense head
                                    </th>
                                    <th>
                                        Narrations
                                    </th>
                                    <th>
                                        Expense Amount
                                    </th>
                                    <th style="width: 110px">
                                        Supporting Image
                                    </th>

                                    <th style="width: 110px">
                                        Date
                                    </th>


                                    {{--<th class="actions text-right" style="width: 13%;">{{ __('voyager::generic.actions') }}</th>--}}
                                </tr>
                                </tfoot>
                            </table>


                            <div class="modal fade" id="edit" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">×</span></button>
                                            <h4 class="modal-title">Update Entry</h4>
                                        </div>
                                        <div class="modal-body">
                                            <form action="{{url('admin/branch-factory-exps/update')}}" method="post" enctype="multipart/form-data">
                                                {{csrf_field()}}
                                                {{method_field('put')}}
                                                <input type="hidden" name="bfe_id" id="bfe_id" value="">
                                                <div class="row">
                                                    <div class="col-md-8">
                                                        <div class="form-group">
                                                            <label style="font-weight: bold">Narrations</label>
                                                            <input type="text" class="form-control"  name="bfe_narration" id="narration" >

                                                        </div>
                                                        <div class="form-group">
                                                            <label style="font-weight: bold">Expense Amount</label>
                                                            <input type="text" class="form-control"  name="bfe_amount" id="amount" >
                                                        </div>

                                                    </div>
                                                    <div class="col-md-4">

                                                        <div class="form-group">
                                                            <div style="width: 100%;height: 179px;    padding-top: 12px;">
                                                                <img style="width:100%;height: 150px;border-radius: 5px;" class="img-fluid" id="target1" />
                                                            </div>
                                                            <input style="width: 104%;" type="file" id="select_image1" name="image" onchange="putImage()" />
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>

                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Single delete modal --}}

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>


        $(document).on("click", ".openImageDialog", function () {
            var myImageId = $(this).data('id');
            $(".modal-body #myImage").attr("src", myImageId);
        });


        $(document).ready( function ()

        {



            var value = $('.input-sm').val();

            console.log('ok',value);



            $('.show').css('color',"black");

            // $('tr').each(function () {
            //
            //     $(this).find('.show').each(function () {
            //
            //
            //             $(this).css("color","black");
            //             $(this).show();
            //
            //
            //     });
            //
            // });

            if(value!= "")
            {
                $('tr').each(function () {


                    var $store_dropdown = $(this).find('.store');
                    var $dropdown_contents = $(this).find('.dropdown-content');

                    $dropdown_contents.empty();

                    $store_dropdown.empty();
                    $store_dropdown.append($("<option />").val("").text("Select One"));


                    $(this).find('.show').each(function () {








                        var a =$(this).text();
                        var r = a.toLowerCase();

                        var n = r.search(value);

                        if(n != "-1")
                        {
                            $(this).css("color","red");
                            $(this).addClass('oks');
                            $(this).removeClass('nops');

                            $dropdown_contents.append("<a >"+a+"</a>");
                            $store_dropdown.append($("<option />").val("s").text(a));

                        }
                        else
                        {
                            $(this).addClass('nops');
                            $(this).removeClass('oks');


                        }
                    });

                    // console.log("new row")










                });
            }
            else
            {
                $('tr').each(function () {


                    var $store_dropdown = $(this).find('.store');
                    var $dropdown_contents = $(this).find('.dropdown-content');

                    $dropdown_contents.empty();

                    $store_dropdown.empty();
                    $store_dropdown.append($("<option />").val("").text("Select One"));


                    $(this).find('.show').each(function () {







                        var a =$(this).text();


                        $dropdown_contents.append("<a >"+a+"</a>");

                    });

                    // console.log("new row")










                });

            }



        });



        $(document).on('keyup',".input-sm", function () {


            var value = $(this).val();

            console.log('ok',value);



            $('.show').css('color',"black");

            // $('tr').each(function () {
            //
            //     $(this).find('.show').each(function () {
            //
            //
            //             $(this).css("color","black");
            //             $(this).show();
            //
            //
            //     });
            //
            // });

            if(value!= "")
            {
                $('tr').each(function () {


                    var $store_dropdown = $(this).find('.store');
                    var $dropdown_contents = $(this).find('.dropdown-content');

                    $dropdown_contents.empty();

                    $store_dropdown.empty();
                    $store_dropdown.append($("<option />").val("").text("Select One"));


                    $(this).find('.show').each(function () {








                        var a =$(this).text();
                        var r = a.toLowerCase();

                        var n = r.search(value);

                        if(n != "-1")
                        {
                            $(this).css("color","red");
                            $(this).addClass('oks');
                            $(this).removeClass('nops');

                            $dropdown_contents.append("<a >"+a+"</a>");
                            $store_dropdown.append($("<option />").val("s").text(a));

                        }
                        else
                        {
                            $(this).addClass('nops');
                            $(this).removeClass('oks');


                        }
                    });

                    // console.log("new row")










                });
            }
            else
            {
                $('tr').each(function () {


                    var $store_dropdown = $(this).find('.store');
                    var $dropdown_contents = $(this).find('.dropdown-content');

                    $dropdown_contents.empty();

                    $store_dropdown.empty();
                    $store_dropdown.append($("<option />").val("").text("Select One"));


                    $(this).find('.show').each(function () {







                        var a =$(this).text();


                        $dropdown_contents.append("<a >"+a+"</a>");

                    });

                    // console.log("new row")










                });

            }



        });
        $(document).ready(function(){
            $('[data-toggle="popover"]').popover();
            trigger: 'focus'
        });
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            // $('#example tfoot th').each(function () {
            //     var title = $(this).text();
            //     $(this).html('<input type="text" placeholder="Search ' + title + '" />');
            // });

            var table=$('#example').DataTable( {
                dom: 'Bfrtip',
                columnDefs: [
                    {
                        search: {
                            search: '',
                            regex: false
                        },
                        targets: [0, 1, 2]
                    },
                    {
                        search: {
                            search: '',
                            regex: false
                        },
                        targets: [3, 4, 5]
                    }
                ],
                buttons: [
                    'pdf',{

                        extend: 'excel',


                        exportOptions: {
                            columns: [ 1,2,4 ]

                        },
                        customize: function( xlsx ) {
                            var sheet = xlsx.xl.worksheets['sheet1.xml'];

                            $('row B[r^="B"]', sheet).attr( 's', '2' );
                        }
                    },{

                        extend: 'csv',


                        exportOptions: {
                            columns: [1,2,4]

                        }
                    },

        ],
                "order": false,
                // "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
            $('#column0_search, #column1_search, #column2_search, #column3_search, #column4_search, #column5_search').on('keyup', function() {
                // Get the column index
                var colIndex = $(this).attr('data-column-index');

                // Set the search value for the column
                table.columns(3).search(this.value).draw();
            });
        } );
        function controlmodal(e){
            // $(e).closest('td').find('.loader').show();
            //     let  loader=$(e).closest('tr').find('.loader');
            //      let myimg= $(e).closest('tr').find('.myImage');
            // $('.myImage')
            //     .on('load', function() { $('.loader').hide(); $('.myImage').show(); console.log('ok') })
            //     .on('error', function() { console.log("error loading image"); });
            $('.loader').show();
            $('.myImage').hide();
            setTimeout(display, 2000);
            function display(){
                $('.loader').hide();
                $('.myImage').show();
            }
        }
    </script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

@stop

