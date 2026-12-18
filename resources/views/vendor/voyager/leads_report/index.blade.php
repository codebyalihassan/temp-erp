@extends('voyager::master')

@php  $queryaccount=new App\QueryAccount(); @endphp
@can('browse',$queryaccount)
<style>
    .loader {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3498db;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 2s linear infinite;
        position: absolute;
        top: 70%;
        left: 50%;
        margin: -20px 0 0 -20px;
        display: none;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .dataTables_filter input{
        width: 200px;
        border-color:rgb(30, 30, 158);
        margin-bottom: 0px;
    }

    .mainth{

    }
    .dot1{
        height: 10px;
        width: 10px;
        background-color: #91bb61;
        border-radius: 50%;
        display: inline-block;
    }  .dot2{
           height: 10px;
           width: 10px;
           background-color: #242424;
           border-radius: 50%;
           display: inline-block;
       }

    .contact-card {
        width: 300px;
        border: 1px solid #ccc;
        border-radius: 5px;
        padding: 15px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        height: 190px !important;
    }

    .contact-card img {
        max-width: 100%;
        border-radius: 50%;
    }

    .contact-card h2 {
        margin-top: 10px;
        font-size: 1.5rem;
    }

    .contact-card p {
        margin: 8px 0;
    }

    .contact-card a {
        color: #007bff;
        text-decoration: none;
    }

    .contact-card a:hover {
        text-decoration: underline;
    }
    hr{
        background-color: black !important;
        color: black !important;
    }
    tr{
        background: none !important;
    }

</style>
<style>
    .container{
        width:1850px;
    }

    body {
        background-color: #EFEFEF !important;
        color: black !important;
    }

    .tab-header {
        padding-bottom: 0px;
        display: flex;
        align-items: center;
        width: 100%;
        margin: auto;

    }

    .row > [class*=col-] {
        margin-bottom: 0px !important;
    }

    .page-title {
        color: black;
        /* color: #555; */
        display: inline-block;
        font-size: 18px;
        font-weight: 700;
        height: auto;
        height: 100px;
        line-height: 43px;
        margin-bottom: 0;
        margin-right: 20px;
        margin-top: 3px;
        /* padding-left: 75px; */
        padding-left: 0px !important;
        padding-top: 28px;
        position: relative;
        font-size: 38px;
    }

    .page-title > i {
        font-size: 36px;
        left: 25px;
        margin-right: 10px;
        position: absolute;
        top: 30px;
        display: none;
    }

    .tab-header .tab-title:nth-child(2) {
        display: flex;
        align-items: center;
    }

    .tab-header .tab-title:nth-child(2) .search {
        width: 100%;
    }

    .tab-header .tab-title:nth-child(2) .search input {
        width: 382px;
        padding: 8px 10px;
        border-radius: 12px;
        border: 1px solid black;
    }

    .tab-header .tab-title:nth-child(2) .bell {
        width: 30%;
        text-align: right;
        padding-right: 32px;
        color: #7FADFC;
    }

    .tab-header .tab-title:nth-child(2) .add_btn {
        width: 20%;
    }

    .tab-header .tab-title:nth-child(2) .add_btn a {
        border-radius: 15px;
        background-color: #28B7DC;
    }

    .tab-header + hr {
        border-bottom: 1px solid black;
        margin-top: 0px;
    }

    .voyager-bell:before {
        content: "^";
        font-size: 25px !important;
    }

    .btn {
        -webkit-font-smoothing: subpixel-antialiased;
        border-radius: 3px;
        font-size: 13px;
        line-height: 1.57142857;
        padding: 10px 14px;
        transition: border .2s linear, color .2s linear, width .2s linear, background-color .2s linear;
    }

    .exhibition-tab-parent {
        display: flex;
        justify-content: center;
        color: black;
        text-align: center;
        margin-bottom: 15px;
    }

    .exhibition-tab-parent .exhibition-tab-inner {
        border: 1px solid;
        border-radius: 10px;
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .exhibition-tab {
        width: 14.28%;
        border-radius: 10px;
        cursor: pointer;
    }
    /*.exhibition-tab:first-child {*/
    /*    width: 30%;*/
    /*    border-radius: 10px;*/
    /*    cursor: pointer;*/
    /*}*/

    .exhibition-tab:hover {
        background-color: #F8DA9F;
    }

    .exhibition-tab h4:nth-child(2) {
        margin-bottom: 0px;
    }

    .exhibition-list {
        color: black;
    }

    .exhibition {
        width: 100%;
        border-radius: 20px;
        padding: 10px 20px;
        background-color: white;
    }

    .team-images img {
        width: 42px;
        height: 42px;
        margin-left: -20px;
        border-radius: 100%;
        border: 1px solid black;
    }

    .team-images img:first-child {
        margin-left: 0px;
    }

    .team-images + div {
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #44DB9C;
    }

    .team-images + div span {
        font-weight: bold;
        margin-left: 10px;
    }

    .team-images + div input {
        width: 20px;
        height: 30px;
        accent-color: #2da774;;
    }

    .exhibition div:first-child, .exhibition hr + div {
        display: flex;
        justify-content: space-between;
    }

    .exhibition h5:nth-child(2) {
        margin-top: 0px;
    }

    .exhibition h5:first-child {
        font-weight: bold;
    }

    .exhibition-image img {
        width: 100%;
        height: 120px;
    }

    .exhibition hr {
        margin-bottom: 0px;
        border-bottom: 1px solid black;
    }

    .exhibition .view-details {
        text-align: center;
    }

    .exhibition .view-details button {
        width: 70%;
        border-radius: 10px;
        background-color: #EFEFEF;
        color: black;

    }

    /*table ------------------------*/
    .table a {
        text-decoration: none;
        color: black;
        background-color: #F1F1F1;
        padding: 8px 10px;
        border-radius: 12px;

    }
    table thead tr th{
        padding: 20px !important;
        background-color: #F5F5FA !important;
    }

    .dropdown-menu > li > a {
        border-radius: 3px;
        padding: 3px 15px 3px 5px;
        transition: background-color .25s;
    }

    .dropdown-menu {
        width: 100%;
        display: none;
        position: absolute;

        border: 1px solid #ccc;
        padding: 5px;
        border-radius: 12px;
    }
    .status .dropdown .dropdown-menu{
        padding: 0px;
    }
    .status .dropdown .dropdown-menu li a{
        padding: 0px;
    }
    .status .dropdown .dropdown-toggle{
        padding: 5px 8px;
    }
    .dropdown:hover .dropdown-menu {
        display: block;
        background-color: #F1F1F1;

    }

    .dropdown {
        list-style: none;


    }
    .dropdown-menu li {
        list-style: none;

        margin: 0;

    }


    .sale_user .dropdown-menu li a:hover{
        color: white !important;
    }
    .sale_user .dropdown-menu li:hover {
        background-color: #28B7DC;
        border-radius: 12px;
        color: white;

    }
    .dropdown-menu>li:last-child>a {
        margin-bottom: 0px !important;
    }


    .status .dropdown .dropdown-menu{
        min-width: 100px !important;
    }

    .table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th, .table > thead > tr > td, .table > thead > tr > th {
        border-top: 1px solid #ddd;
        line-height: 1.428571429;
        padding: 8px;
        vertical-align: baseline !important;
    }

    .dropdown-menu-icon {
        width: 25px;
        height: 25px;
        margin-right: 10px;
        border-radius: 50%;
    }

    .dropdown span.caret{
        color: black;
    }
    .dropdown span.caret::before{
        color: black;
    }
    .srp::-webkit-scrollbar {
        /*display: none !important;*/
        /*width: 500px;*/
        /*height: 2px;*/

    }
    .srp .srp-user:nth-child(7) {
        border-right: none;

    }
</style>
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Leads Report
                </p>

            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    {{--@can('browse')--}}
    @section('content')
        <div class="container-fluid">

            <div class="page-content browse container-fluid">
                {{--@include('voyager::alerts')--}}
                <div class="row">

{{--                    <div class="col-md-2">--}}
{{--                        <label>From Date</label>--}}
{{--                        <input type="date" class="form-control from_date" name="from_date"  value="{{@$from_date}}">--}}
{{--                    </div>--}}
{{--                    <div class="col-md-2">--}}
{{--                        <label>End Date</label>--}}
{{--                        <input type="date" class="form-control end_date" name="end_date" value="{{@$to_date}}">--}}
{{--                    </div>--}}
                    <div class="col-md-2">
                        <label>Sale Representative</label>
                        <select class="form-control select2 salerep" name="salerep">
                            <option value="all">All</option>
                            @foreach($salerep as $dt)
                            <option @if(@$_REQUEST['salerep']==$dt->id) selected @endif value="{{$dt->id}}">{{$dt->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Select Type</label>
                        <select class="form-control select2 type"  name="type">
                            <option value="all">All</option>
                            <option @if(@$_REQUEST['type']=="pending") selected @endif value="pending">Pending Leads</option>
                            <option @if(@$_REQUEST['type']=="processing") selected @endif  value="processing">Processing Leads</option>
                            <option @if(@$_REQUEST['type']=="complete") selected @endif  value="complete">Complete Leads</option>
                            <option @if(@$_REQUEST['type']=="close") selected @endif  value="close">Close Leads</option>
                            <option  @if(@$_REQUEST['type']=="followup") selected @endif value="followup">Pending Followup</option>

                        </select>
                    </div>
                    <div class="col-md-1">

                        <button type="submit" class="btn btn-info filter" style="margin-top: 30px">Filter</button>
                    </div>


                    <div class="col-md-12">

                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div id="loader" class="loader"></div>


                                <div class="table-responsive appendlead">
                                    <table id="example" class="table table-hover tablemain">
                                        <thead>
                                        @include('vendor.voyager.leads_report.tableheader')

                                        </thead>
                                        <tbody class="appendbody">
{{--                                        @dd($leads);--}}
                                        @if(count($leads)>0)
                                            @foreach($leads as $dt)
@include('vendor.voyager.leads_report.table')
                                            @endforeach
                                        @endif
                                        </tbody>
                                    </table>
                                </div>


                    </div>
                </div>
            </div>

        </div>




                <div class="modal fade" id="closeform" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-warning"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-12" style="margin-bottom: 4px"><h4
                                            class="text-center">SEND Invoice</h4></div>
                                </div>
                                <form action="{{url('admin/us-estimate-invoice/send')}}" method="post"
                                      enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('post')}}
                                    <input type="hidden" id="bill_id" name="invoice_id" value="">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <label class="font-weight-bold">Customer Emial
                                                Address</label>
                                            <input type="email" class="form-control" required
                                                   id="customer_email" autocomplete="off" name="email">
                                        </div>

                                        <div class="col-md-12">
                                            <label class="font-weight-bold">Cc</label>
                                            <input type="email" class="form-control"
                                                   value="sales@print247.us" required autocomplete="off"
                                                   name="email_cc">
                                        </div>

                                        <div class="col-md-12">
                                            <label class="font-weight-bold">Bcc</label>
                                            <input type="email" class="form-control" required
                                                   value="ceo@biotechprint.com" autocomplete="off"
                                                   name="email_bcc">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close" value="Send Email"
                                               class="btn btn-primary">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>

                <div class="modal fade" id="del" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-danger"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <form action="{{url('admin/query-account/destroy')}}"
                                      method="post"
                                      enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('delete')}}
                                    <input type="hidden" id="order_id" name="invoice_id" value="">
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close"
                                               value="yes Delete it."
                                               class="btn btn-danger">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>


                <div class="modal fade" id="approve_by_customer" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true"></span></button>
                                <h4 class="modal-title alert alert-warning"
                                    style="text-align: center;margin-bottom: 0px">

                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                    want
                                    to Send This Bill For Approval.

                                </h4>
                            </div>
                            <div class="modal-body">
                                <form action="{{url('admin/us-estimate-invoice/approve_by_customer')}}"
                                      method="post" enctype="multipart/form-data">
                                    {{csrf_field()}}
                                    {{method_field('post')}}
                                    <input type="hidden" id="invoice_id" name="invoice_id" value="">

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default pull-left"
                                                data-dismiss="modal">Close
                                        </button>
                                        <input type="submit" id="save" name="close" value="Yes I'm Sure"
                                               class="btn btn-primary">
                                    </div>
                                </form>
                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>

                <div class="modal fade payment_status_modal" style="display: none;">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h4 class="modal-title">View Payment</h4>
                                <button type="button" class="close" data-dismiss="modal"
                                        aria-label="Close">
                                    <span aria-hidden="true">&times;</span></button>
                            </div>

                            <div class="modal-body payment_status_modal_body">

                            </div>

                        </div>
                        <!-- /.modal-content -->
                    </div>
                    <!-- /.modal-dialog -->
                </div>

    @endsection
    {{--@else--}}
    {{--    @include('vendor.voyager.errors.authenticate_error')--}}

    {{--@endcan--}}

@endcan
@section('javascript')



<script>
    $(document).ready(function () {
    @if(@$_REQUEST['salerep'])
            $(".appendlead").empty();
@endif


        var url = window.location.href;


        $.get(url, function (data) {
            // Parse the URL to extract the parameters
            var urlParams = new URLSearchParams(window.location.search);
            var salerep = urlParams.get("salerep");
            var type = urlParams.get("type");

          if(salerep && type){

              var settings = {
                  "url": "https://erp.print247.us/admin/table_leads_report_ajax/"+salerep+"/"+type,
                  "method": "GET",
                  "timeout": 0,
                  "headers": {
                      "Cookie": "XSRF-TOKEN=eyJpdiI6InlVd2VjR3MvVkpWU3hUY2FmRlpXSUE9PSIsInZhbHVlIjoiWTE5UzZXV25xNXJGRW9NZDFhRWkzYjlVcmg1T0lFcXBFaStRQzI5ZVlIU0h4YnZkYWZqdmlEN09yQlJBL2xtL0ZoT0dVOVZaU3VNNDRLRHhUaHN3cmwzcGZWQTlZY3RzNlBMUE5ZaWl1K3NWQWJ3cjdFRWhyeUUrYXMzVFRCY3kiLCJtYWMiOiJiMDYwN2Y0YTQ4ZDk3ZmJiYzZjOTc0YWQzYWE0MDI4Mzk2YjljNDAyMjY2ZWFiNjA4ODc5Yzk3YTBmY2I0M2M0IiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6InZ3TWY2Z0JhK1RyZTVpNzFLcWh5S0E9PSIsInZhbHVlIjoidlpoL1VKQmZyUmhpZDJVZ0x4eFo3d25ISUhyN1ZaanA3TUpzU2ErNndjYUIvNDJQemRlaThCYjBaVGljSU9Vdy92by9pWGVxSmF4NVkxb1hGbkY1UVdVcTdac1pCNk41NHdCNUdqdTh3K29pOFZFczByMnVYWWhVWnJaR05MMjQiLCJtYWMiOiJiOWVlNzg2NDZmMWVkYjlhZjgxZjZkNzFiZDk0YjNiNTk0YThmOWQyNDVlMmFiNTZlNjkyMGEyOGRiM2ZkMWJjIiwidGFnIjoiIn0%3D"
                  },
              };
              $("#loader").show(); // Show the loader before making the AJAX request

              $(".appendlead").empty();

              $.ajax(settings).done(function (response) {

                  // table.row.add(response).draw();
                  $(".appendlead").html(response);


                  $("#loader").hide(); // Show the loader before making the AJAX request

              });
          }
        });
    });

    function removeAllParameters(url) {

        var urlParts = url.split('?'); // Split the URL into base and parameters
        var baseUrl = urlParts[0]; // Get the base URL

        // Reconstruct the URL without any parameters
        var newUrl = baseUrl;

        return newUrl;
    }



    $(document).ready(function() {
        $(".filter").click(function() {
            var from_date=$(".from_date").val();
            var end_date=$(".end_date").val();
            var salerep = $(".salerep  option:selected").val();
            var type = $(".type  option:selected").val();
            var currentUrl = window.location.href;
            console.log(currentUrl)
            url=removeAllParameters(currentUrl);
            console.log(url)
            var newUrl=url+"?salerep="+salerep+"&type="+type;
            history.pushState(null, null, newUrl);



            var settings = {
                "url": "https://erp.print247.us/admin/table_leads_report_ajax/"+salerep+"/"+type,
                "method": "GET",
                "timeout": 0,
                "headers": {
                    "Cookie": "XSRF-TOKEN=eyJpdiI6InlVd2VjR3MvVkpWU3hUY2FmRlpXSUE9PSIsInZhbHVlIjoiWTE5UzZXV25xNXJGRW9NZDFhRWkzYjlVcmg1T0lFcXBFaStRQzI5ZVlIU0h4YnZkYWZqdmlEN09yQlJBL2xtL0ZoT0dVOVZaU3VNNDRLRHhUaHN3cmwzcGZWQTlZY3RzNlBMUE5ZaWl1K3NWQWJ3cjdFRWhyeUUrYXMzVFRCY3kiLCJtYWMiOiJiMDYwN2Y0YTQ4ZDk3ZmJiYzZjOTc0YWQzYWE0MDI4Mzk2YjljNDAyMjY2ZWFiNjA4ODc5Yzk3YTBmY2I0M2M0IiwidGFnIjoiIn0%3D; laravel_session=eyJpdiI6InZ3TWY2Z0JhK1RyZTVpNzFLcWh5S0E9PSIsInZhbHVlIjoidlpoL1VKQmZyUmhpZDJVZ0x4eFo3d25ISUhyN1ZaanA3TUpzU2ErNndjYUIvNDJQemRlaThCYjBaVGljSU9Vdy92by9pWGVxSmF4NVkxb1hGbkY1UVdVcTdac1pCNk41NHdCNUdqdTh3K29pOFZFczByMnVYWWhVWnJaR05MMjQiLCJtYWMiOiJiOWVlNzg2NDZmMWVkYjlhZjgxZjZkNzFiZDk0YjNiNTk0YThmOWQyNDVlMmFiNTZlNjkyMGEyOGRiM2ZkMWJjIiwidGFnIjoiIn0%3D"
                },
            };
            $("#loader").show(); // Show the loader before making the AJAX request

            $(".appendlead").empty();

            $.ajax(settings).done(function (response) {

                // table.row.add(response).draw();
             $(".appendlead").html(response);


                $("#loader").hide(); // Show the loader before making the AJAX request

            });
            // Add your code to handle the button click here.
        });
    });



</script>


    <script>
        var invoice_table;
    </script>






    <script>

        $(document).on('submit', '#post_payment_status', function (e) {
            e.preventDefault();
            let invoice_id = $('#invoice_modal_id').val();
            console.log(invoice_id)
            let url = '/admin/us_estimated_invoice/change/payment_status/' + invoice_id;

            var formData = $(this).serialize();
            $.ajax({
                url: url,
                method: "POST",
                data: formData,
                success: function (response) {
                    // Handle success response
                    // You can display a success message or perform any other actions
                    $(".payment_status_modal").modal('hide');
                    history.back();
                    location.reload();


                },
                error: function (xhr) {
                    alert("Error: " + xhr.status + " " + xhr.statusText);
                }
            });
        });

    </script>

    <script>

        $(document).on('click', '.change_payment_status_btn', function (e) {

            $(".payment_status_modal").modal('show');
            let invoice_id = $(this).attr('data-action');


            let url = '/admin/us_estimated_invoice/change/payment_status/' + invoice_id;

            $.ajax({
                url: url,
                method: "GET",
                success: function (response) {
                    console.log(response)
                    $(".payment_status_modal_body").html(response);
                    $(".payment_status_modal").modal('show');
                },
                error: function (xhr) {
                    alert("Error: " + xhr.status + " " + xhr.statusText);
                }
            });
        });
        $(document).on('keyup', '.amount-number', function (e) {
                console.log('change')
                var inputValue = $(this).val();

                // Remove any non-numeric characters except decimal point
                var cleanedValue = inputValue.replace(/[^0-9.]/g, '');

                // Check if the cleaned value is a valid decimal number
                if (/^\d*\.?\d*$/.test(cleanedValue)) {
                    // Update the input field value with the cleaned value
                    $(this).val(cleanedValue);
                } else {
                    // If input is not a valid decimal number, reset the input field
                    $(this).val('');
                }

            }
        );

        $(document).on('click', '#check_payment_invoice_btn', function (e) {
            let invoice_id = $(this).attr('data-action');


            let url = '/admin/us_estimated_invoice/check/invoice/' + invoice_id;

            $.ajax({
                url: url,
                method: "GET",
                success: function (response) {
                    $(".payment_status_modal_body").html(response);
                    $(".payment_status_modal").modal('show');
                },
                error: function (xhr) {
                    alert("Error: " + xhr.status + " " + xhr.statusText);
                }
            });
        });

    </script>


    <script>
        $(document).on('change', '.changestatus', function () {


            var selection = $(this).find('option:selected');

            // var pasting = selection.data('pasting');
            var resourceId = selection.data('id');
            var newStatus = $(this).val();
            if (newStatus == "") {
                alert("Please Select Status");
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    // User clicked "OK"
                    // Perform the desired action

                    $.ajax({
                        url: '/admin/us-estimate-invoice/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                        },
                        success: function (response) {
                            // Handle success response
                            window.location.href = "https://erp.print247.us/admin/us-estimate-invoice";
                        },
                        error: function (xhr, status, error) {
                            // Handle error response
                            window.location.href = "https://erp.print247.us/admin/us-estimate-invoice";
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
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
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
            modal.find('.modal-title').text('Are you sure you want to Cancel This  Order ' + ref_no + '');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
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
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
            modal.find('.modal-body #bill_id').val(id);
            modal.find('.modal-body #email').val(email);
            modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#approve_by_customer').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var invoice_id = button.data('invoice_id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var title = button.data('title'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure This ' + title + ' ' + ref_no + ' is approved by customer?');
            modal.find('.modal-body #invoice_id').val(invoice_id);
        });
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            invoice_table = $('.tablemain').DataTable({
                "order": false,
                "pageLength": 25,
//                "order": [[ 3, "desc" ]]
            });
        });
    </script>
    <script>
        $(document).ready(function () {
            $("#myInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });
    </script>
                    <script>
                        $(document).on('click','.delete-payment',function () {
                            var confirm = window.confirm('Are you sure you want to delete this payment?');
                            if (confirm) {

                                var id = $(this).attr('data-action');
                                var url = '/admin/us_estimated_invoice/detail/delete';
                                let token = "{{csrf_token()}}";
                                var data = {id: id,  _token: token};
                                $.ajax({
                                    url: url,
                                    type: 'POST',
                                    data: data,
                                    success: function (data) {

                                        if (data.status == true) {

                                            toastr.success(data.message);

                                            location.reload();

                                        } else {
                                            toastr.error(data.message);
                                        }
                                    }
                                });
                            }


                        });


                    </script>

@stop
