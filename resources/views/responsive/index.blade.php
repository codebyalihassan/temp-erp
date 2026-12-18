@extends('voyager::master1')
@php  $jobcardss=new App\Models\UsCustomerOrderLastest(); @endphp
{{--@can('browse',$jobcardss)--}}

    @section('page_header')
        <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">

        <style>
            .mySlides {display:none;}


            .color{
                color: red;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;}
            label{
                color: black;
            }
            .chk{
                width: 12%;
            }
            .panel-body .select2-selection {
                border: 1px solid black;
            }
            .form-control {
                color: #76838f;
                background-color: #fff;
                background-image: none;
                border: 1px solid black;
                border-radius: 0px;
            }
            .btn_set{
                margin-top: 25%;
                /*font-size: 12px;*/
                padding: 6px 7px 6px 7px;
            }
            #errmsg
            {
                color: red;
                position: absolute;
            }
            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .input[type="number"] {
                -moz-appearance: textfield;
            }
            .qtyss{
                color: green;
            }
            /*.font-weight-bold {*/
            /*    font-weight: 500 !important;*/
            /*    display: block;*/
            /*    !* font-size: 14px; *!*/
            /*    white-space: nowrap;*/
            /*    overflow: hidden;*/
            /*    text-overflow: ellipsis;*/
            /*}*/
            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="checkbox"][id^="cb"] {
                display: none;
            }

            .check_img > ul > li > label {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label:before {
                background-color: white;
                color: white;
                content: " ";
                display: block;
                border-radius: 50%;
                border: 1px solid grey;
                position: absolute;
                top: -5px;
                left: -5px;
                width: 25px;
                height: 25px;
                text-align: center;
                line-height: 28px;
                transition-duration: 0.4s;
                transform: scale(0);
            }

            label img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label {
                border-color: #ddd;
            }

            :checked + label:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label img {
                transform: scale(0.9);
                box-shadow: 0 0 5px #333;
                z-index: -1;
            }.pms_input{
                 width: 75%;
                 display: inline;
                 height: 28px;
                 border-radius: 5px;
             }
            .pms_chk{
                width: 12%;
                display: inline;
            }
            .select2-container--default .select2-results__option[aria-disabled=true] {
                color: white;
                background-color: #ccc;
            }.table {
                 width: 100%;
                 max-width: 100%;
                 margin-bottom: 0px;
             }.row {
                  margin-right: 0px;
                  margin-left: 0px;
              }.row>[class*=col-] {
                   margin-bottom: 0px;
               }
            th{
                background: #efefef !important;
            }
            .qr-pic{
                text-align: end;
            }

            #myTab li{
                margin-right: 10px;
            }

            #myTab li a{
                color: #333;
                font-weight: bold;
                text-decoration: none;
                padding: 10px;
                border-radius: 5px;
            }
            #myTab li a span{
                background-color: #ccc;
                color: #fff;
                padding: 2px 5px;
                margin-left: 5px;
            }
            .dataTables_filter label input{
                width: 100%;
            }

            @media only screen and (max-width: 768px) {
                .container-fluid{
                    padding: 0px;
                }
                .content-table{
                    margin-left: 11px;
                    padding: 0px;
                }
                .tab-content>div{
                    padding: 10px 0px 0px 0px;
                }
                .panel-bordered>.panel-body {
                    padding: 20px 5px 10px;
                }
            }
            @media only screen and (max-width: 767px) {
                .qr-pic{
                    text-align: start;
                    margin-bottom: 5px;
                }
                #myTab li{
                    padding-right: 0px;
                    margin-right: 0px;
                }
                #myTab li a{
                    font-size: 11px;
                    padding-right: 0px;
                }
                #myTab li a span{
                    padding: 2px;
                }
            }
            @media only screen and (max-width: 640px){
                #example_length{
                    margin-top: 20px;
                }
                .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_length {
                    float: none;
                    text-align: left;
                }
            }
            @media only screen and (max-width: 516px){
                .dataTables_filter{
                    width: 150px;
                }
            }
            @media only screen and (max-width: 416px){
                .dataTables_filter{
                    width: 100px;
                }
            }

        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-sm-12" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                        Quotation Request
                    </p>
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
                <div class="col-md-12 content-table">



                    <div class="panel panel-bordered">

                        <div class="panel-body">

                            <ul class="nav nav-tabs" id="myTab" style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                <li class="active"><a data-toggle="tab" href="#sup">Pending Supervisor<span> (1)</span></a></li>
{{--                                <li class=""><a data-toggle="tab" href="#qcreated">Qoute Created <span>(1)</span></a></li>--}}

                            </ul>
        @php
//            $web = 0;
        $mobile = 1;
@endphp
                                    <div class="tab-content">
                                        <div id="sup" class="tab-pane fade in active">
                                            <div class="table-responsive">

                                                <table id="example" class="table table-hover example-table">
                                                    <thead>
                                                    <tr >
                                                        <th>
                                                            Representative
                                                        </th>

                                                        <th style="width: 85px;">
                                                            Order No
                                                        </th>
                                                        <th>
                                                            Job Name
                                                        </th>
                                                        <th>
                                                            Company Name
                                                        </th>

                                                        <th>
                                                            Order Date
                                                        </th>



                                                        <th>
                                                            Status
                                                        </th>
                                                        <th>
                                                            Change Status
                                                        </th>

                                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                    </tr>
                                                    </thead>

                                                    <tbody>
                                                    @if(@$pending_sups)
                                                        @foreach($pending_sups as $customer_order)
                                                            @include('vendor.voyager.us_customer_order_leatest.browse_tab')
                                                        @endforeach
                                                    @endif
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            @stop

        {{--@else--}}
        {{--    @include('vendor.voyager.errors.authenticate_error')--}}

        {{--@endcan--}}

        @section('javascript')
            <script>
                $(document).on('change', '.changestatus', function () {
                    var selection = $(this).find('option:selected');

                    // var pasting = selection.data('pasting');
                    var resourceId = selection.data('id');
                    var newStatus=$(this).val();
                    if(newStatus==""){
                        alert("Please Select Status");
                    }else {
                        if (confirm("Are you sure you want to proceed?")) {
                            // User clicked "OK"
                            // Perform the desired action

                            $.ajax({
                                url: '',
                                type: 'post',
                                data: {
                                    status: newStatus,

                                },
                                success: function (response) {
                                    // Handle success response
                                    location.reload(true);

                                },
                                error: function (xhr, status, error) {
                                    // Handle error response
                                    location.reload(true);

                                }
                            });
                        } else {
                            $(this).val("");
                            // User clicked "Cancel"
                            // Perform any necessary cleanup or handle the cancellation
                            console.log("Cancel clicked");
                        }
                    }



                });

                $('#closeform').on('show.bs.modal', function (event) {
                    // console.log('model opened');
                    var button = $(event.relatedTarget);// Button that triggered the modal
                    var id = button.data('id'); // Extract info from data-* attributes
                    var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                    var email = button.data('email'); // Extract info from data-* attributes
                    var customer_email = button.data('customer_email'); // Extract info from data-* attributes




                    var modal = $(this);
                    modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
                    modal.find('.modal-body #bill_id').val(id);
                    modal.find('.modal-body #email').val(email);
                    modal.find('.modal-body #customer_email').val(customer_email);
                });
                $('#del').on('show.bs.modal', function (event) {
                    // console.log('model opened');
                    var button = $(event.relatedTarget);// Button that triggered the modal
                    var id = button.data('id'); // Extract info from data-* attributes
                    var ref_no = button.data('ref_no'); // Extract info from data-* attributes






                    var modal = $(this);
                    modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no +'');
                    modal.find('.modal-body #order_id').val(id);
                    // modal.find('.modal-body #email').val(email);
                    // modal.find('.modal-body #customer_email').val(customer_email);
                });
                $('#dieline').on('show.bs.modal', function (event) {
                    // console.log('model opened');
                    var button = $(event.relatedTarget);// Button that triggered the modal
                    var id = button.data('id'); // Extract info from data-* attributes
                    var ref_no = button.data('img'); // Extract info from data-* attributes
                    let img='<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';

                    jQuery.each( ref_no, function( i, val ) {
                        console.log(i);
                        if(i==0) {
                            img = img + '<a  href="' + val.file + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + val.file + '" ><div class="carousel-caption" > <h3 style="color: black">'+val.job_name+'</h3> <h3 style="color: black">Area: '+val.area+'</h3> </a></div> </div>';

                        }
                        else{
                            img = img + '<a  href="' + val.file + '" target="_blank"><div class="item"> <img style="width: 100%;height: 100%;" src="' + val.file + '" alt="..."><div class="carousel-caption"> <h3 style="color: black">'+val.job_name+'</h3> <h3 style="color: black">Area: '+val.area+'</h3> </a></div> </div>';

                        }



                    });
                    img=img+'</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
                    // alert(img);
                    // alert(slide);

                    $("#asslide").html(img);


                    // $(".text").html("Area= "+val.area+".");
                    var modal = $(this);
                    modal.find('.modal-title').text('Dieline Images');
                    modal.find('.modal-body #cid').val(id);
                    modal.find('.modal-body #ref_no').val(ref_no);
                    modal.find('.modal-body #ref_no').val(ref_no);

                    // modal.find('.modal-body #customer_email').val(customer_email);
                });
                $('#proforma_invoice').on('show.bs.modal', function (event) {
                    // console.log('model opened');
                    var button = $(event.relatedTarget);// Button that triggered the modal
                    var id = button.data('id'); // Extract info from data-* attributes
                    var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                    var email = button.data('email'); // Extract info from data-* attributes
                    var customer_email = button.data('customer_email'); // Extract info from data-* attributes




                    var modal = $(this);
                    modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
                    modal.find('.modal-body #bill_id').val(id);
                    modal.find('.modal-body #email').val(email);
                    modal.find('.modal-body #customer_email').val(customer_email);
                });
                $('#approve_by_customer').on('show.bs.modal', function (event) {
                    // console.log('model opened');
                    var button = $(event.relatedTarget);// Button that triggered the modal
                    var quotation_id = button.data('quotation_id'); // Extract info from data-* attributes
                    var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                    var title = button.data('title'); // Extract info from data-* attributes


                    var modal = $(this);
                    modal.find('.modal-title').text('Are you sure This '+title +' ' + ref_no +' is approved by customer?');
                    modal.find('.modal-body #quotation_id').val(quotation_id);
                });
                $(document).ready(function() {
                    $('.deleteCustom').click(function () {
                        var id = $(this).attr('dataid');
                        $('#deleteid').val(id);
                        $('#myModal').modal('show');
                    });})
                $(document).ready(function() {
                    $('#create_us_customer').click(function () {
                        $('#myModal').modal('show');
                    });})
                // /*        $(document).ready(function() {
                //             $('#dieline').click(function () {
                //                 var button = $(event.relatedTarget);// Button that triggered the modal
                //                 var id=$(this).attr("data-id");
                //                 var ref_no = button.data('ref_no'); // Extract info from data-* attributes
                //                 alert(id);
                //                 var modal = $(this);
                //                 modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no +' For Approval');
                //                 modal.find('.modal-body #cid').val(id);
                //                 modal.find('.modal-body #ref_no').val(ref_no);
                //                 $('#myModal').modal('show');
                //             });})*/
            </script>
            <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
            <script>
                $(document).ready(function() {
                    $('.example-table').DataTable( {
                        "order": false,
                        "order": [[ 1, "desc" ]]
                    } );
                } );
            </script>
            <script>
                $(document).ready(function(){
                    $("#myInput").on("keyup", function() {
                        var value = $(this).val().toLowerCase();
                        $("#myTable tr").filter(function() {
                            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                        });
                    });
                });
                jQuery('form').submit(function(){
                    $(this).find(':submit').attr( 'disabled','disabled' );
                });

            </script>
            <script>
                var slideIndex = 1;
                showDivs(slideIndex);

                function plusDivs(n) {

                    showDivs(slideIndex += n);
                }

                function showDivs(n) {
                    var i;
                    var x = document.getElementsByClassName("mySlides");

                    if (n > x.length) {slideIndex = 1}
                    if (n < 1) {slideIndex = x.length}
                    for (i = 0; i < x.length; i++) {
                        x[i].style.display = "none";

                    }
                    x[slideIndex-1].style.display = "block";

                    return false

                }



            </script>

        @stop
