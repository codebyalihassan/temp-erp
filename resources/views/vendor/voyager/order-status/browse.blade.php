@extends('voyager::master')

@php  $customerset=new App\OrderStatusProduction(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">

        <style>
            .th_sub{
                min-width: 68px !important;
                padding: 2px 2px 2px 2px !important;
            }
            .loader {
                border: 4px solid #f3f3f3;
                border-top: 4px solid #3498db;
                border-radius: 50%;
                width: 40px;
                height: 40px;
                animation: spin 2s linear infinite;
                top: 70%;
                left: 50%;
                margin: -20px 0 0 -20px;
                display: none;
                z-index: 2;
                position: fixed;
                left: 50%;
                top: 50%;

            }
            .tablenre {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
                border: 1px solid #ddd;
                border-radius: 5px;
                background-color: transparent;

            }

            td, th {
                border: 1px solid black;
                text-align: center;
            }

            .maintile {
                color: #0a58ca;
                font-weight: 800;
            }

            .mainqty {
                color: red;
                font-weight: 800;
            }

            .mainheading {
                color: black;
                font-weight: 800;
            }

            .mainname {
                color: black;
                font-weight: 800;
            }

            table {
                border-collapse: collapse !important;
                caption-side: bottom !important;
                background-color: white !important;
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                       Production Status
                    </p>

                    <div class="panel panel-bordered">
                        <div class="panel-body" style="position: relative">
                            <div style="height:100vh;width:100%; position: fixed; top: 0; backdrop-filter: blur(1px); z-index: 2 " class="showdiv"></div>

                            <div id="loader" class="loader"></div>


                            <div id="appendbody">
                                @include('vendor.voyager.order-status.tablebody')

                            </div>

                        </div>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 0px">
                        @if ($message = Session::get('info'))
                            <div class="alert alert-success alert-block" style="opacity: 0.7">
                                <button type="button" class="close" style="right: -19px;top: -16px;"
                                        data-dismiss="alert">×
                                </button>
                                <strong>{{ $message }}</strong>
                            </div>
                        @endif
                    </div>
                </div>


            </div>
            @stop

            @section('content')


            @stop

            @else
                @include('vendor.voyager.errors.authenticate_error')

            @endcan
            @if(1)
                @section('javascript')
                    @else
                        @section('javascript1')
                            @endif

                            <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
                            <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
                            <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
                            <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
                            <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
                            <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
                            <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>


                            <script>
                                $(document).ready(function () {
                                    $(".showdiv").hide();
                                    $('.example').DataTable({
                                        "order": false,
                                        "pageLength": 25,
                                        dom: 'Bfrtip',
                                        buttons: [
                                            'copy','pdf',{

                                                extend: 'excel',


                                                exportOptions: {
                                                    columns: [ 0, 1, 2, 3,4,5 ,6,7]

                                                },
                                                customize: function( xlsx ) {
                                                    var sheet = xlsx.xl.worksheets['sheet1.xml'];

                                                    $('row B[r^="B"]', sheet).attr( 's', '2' );
                                                }
                                            },{

                                                extend: 'print',


                                                exportOptions: {
                                                    columns: [ 0, 1, 2, 3,4,5 ,6,7]

                                                }
                                            }
                                        ],

//                "order": [[ 3, "desc" ]]
                                    });
                                });
                            </script>
        <script>
            $(document).on("change",".changestatus", function() {
                var status=$(this).closest('tr').find('.changestatus').val();
                var id=$(this).closest('tr').find('.changeid').val();
                $("#loader").show();
                $(".showdiv").show();

                $.get("https://erp.print247.us/admin/order-status-productions/"+id+"?status="+status, function(data){
                    $('#appendbody').empty();

                    $("#loader").hide();
                    $(".showdiv").hide();
                    $('#appendbody').html(data);





                    console.log(data);
                });
            });
        </script>

    @stop
