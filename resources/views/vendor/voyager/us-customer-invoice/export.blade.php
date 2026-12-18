@extends('voyager::master')

@php  $pendinginvoice=App\Models\UsCustomerInvoice::first(); @endphp
@can('browse',$pendinginvoice)





@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-8" style="margin-bottom: 0px">


                <p class="page-title">
                    <i class="far fa-clock"></i>
                   Us Customer Invoice
                </p>

                @if((@$employee))
                    <button class="btn btn-primary print activeEmp" id="print" >Print</button>
                    <div id="dialog">

                    </div>
                @endif
            </div>
            <div class="col-md-4" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>



    </div>
@stop

@section('content')
    {{--    @dd($departmentid)--}}
    {{--    <link rel="stylesheet" href="https://unpkg.com/bootstrap-table@1.15.5/dist/bootstrap-table.min.css">--}}
    {{--    <link rel="stylesheet" href="https://unpkg.com/bootstrap-table@1.15.5/dist/extensions/fixed-columns/bootstrap-table-fixed-columns.css">--}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}

        <div class="row" >
            <div class="col-md-1" ></div>
            <div class="col-md-10">

                <div class="panel panel-bordered">


                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>

                                    <th>
                                       Customer Name
                                    </th>
                                    <th>
                                        Total Sale
                                    </th>
                                    <th>
                                        Balance
                                    </th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($total as $totals)
                                    {{--@dd($totals->customer->company_name);--}}
                                    <tr>
                                        <td style="width: 50%">
                                            {{@$totals->customer->company_name}}
                                        </td>
                                        <td style="width: 50%">
                                            {{number_format($totals->total,2)}}
                                        </td>
                                        <td style="width: 50%">
                                            {{number_format($totals->temp,2)}}
                                        </td>
                                    </tr>
                                @endforeach
                                {{--                                @dd($invoices);--}}
                                </tbody>
                            </table>










                    </div>
                </div>
            </div>
        </div>





@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')

    <script src="https://unpkg.com/bootstrap-table@1.15.5/dist/bootstrap-table.min.js"></script>
    <script src="https://unpkg.com/bootstrap-table@1.15.5/dist/extensions/fixed-columns/bootstrap-table-fixed-columns.js"></script>





    <script>
        $(document).ready(function() {
            $('#example').DataTable( {


                //fixedColumns:   true,
                pageLength: 100,
                dom: 'Bfrtip',
                buttons: [
                    'copy','pdf',{

                        extend: 'excel',



                        customize: function( xlsx ) {
                            var sheet = xlsx.xl.worksheets['sheet1.xml'];

                            $('row B[r^="B"]', sheet).attr( 's', '2' );
                        }
                    },{

                        extend: 'csv',



                    },{

                        extend: 'print',



                    }
                ],

            } );
        } );
    </script>
    <script>
        $(function() {

            var d = new Date();
            var year = d.getFullYear();
            var month = d.getMonth();


            var range = "2019:"+year;

            $('.date-picker').datepicker( {
                changeMonth: true,
                changeYear: true,
                showButtonPanel: true,
                yearRange:  range,
                dateFormat: 'yy-m-d',
                onClose: function(dateText, inst) {
                    $(this).datepicker('setDate', new Date(inst.selectedYear, inst.selectedMonth, inst.selectedDay));
                }
            });
        });


    </script>
    <script>

    </script>



    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

    <script>


    </script>
    <script>
        function showImage(src, target) {
            var fr = new FileReader();

            fr.onload = function(){
                target.src = fr.result;
            }
            fr.readAsDataURL(src.files[0]);

        }
        function putImage1() {
            var src = document.getElementById("select_image");
            var target = document.getElementById("target");
            showImage(src, target);
        }
    </script>
    <script>


        $(document).on("click", "#holiday", function () {




            if( $('#holiday').is(':checked'))
            {
                toastr.error('Holiday Selected! You are not able to select sheet')
                $('.file').attr('disabled',true);
                $('#attach_file1').hide();
            }
            else {
                toastr.success('You UnSelect Holiday! Now you can select Sheet to upload')
                $('.file').attr('disabled',false);
                $('#attach_file1').show();
            }

        });




        $(document).on("click", "#holiday_edit  ", function () {


            if( $('#holiday_edit').is(':checked'))
            {
                toastr.error('Holiday Selected! You are not able to select sheet')
                $('.file').attr('disabled',true);
                // $(".file").attr("required", "false");
                $('#attach_file').hide();


            }
            else {
                toastr.success('You UnSelect Holiday! Now you can select Sheet to upload')
                $('.file').attr('disabled',false);
                // $(".file").attr("required", "true");
                $('#attach_file').show();

            }

        });

        $(document).on("click", "#btn", function () {


            if( $('#holiday_edit').is(':checked'))
            {
                // toastr.error('Holiday Selected! You are not able to select sheet')
                $('.file').attr('disabled',true);
                $('#attach_file').hide();


            }
            else {
                // toastr.success('You UnSelect Holiday! Now you can select Sheet to upload')
                $('.file').attr('disabled',false);
                $('#attach_file').show();

            }

        });


        $(document).ready(function() {
            $(document).on("click", ".openImageDialog", function () {
                var myImageId = $(this).data('id');
                var reverseinvoice = $(this).data('reverseinvoice');

                $(".modal-body #myImage").attr("src", myImageId);
                $(".modal-footer #reverse").val(reverseinvoice);
            });
        });
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });
    </script>

    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

@stop
