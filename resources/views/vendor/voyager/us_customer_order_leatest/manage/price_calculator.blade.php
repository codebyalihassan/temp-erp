@php
    $enable = 0;
    $jobcardss = App\Models\UsCustomerOrderLastest::first();
@endphp

@extends('voyager::master')

@can('edit', $jobcardss)
    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            .color{
                color: red;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;}
            label2{
                color: black;
            }
            .chk{
                width: 12%;
            }
            .panel-body .select2-selection {
                border: 1px solid black;
                background: #F7F7F9;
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
                font-size: 12px;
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
            .font-weight-bold {
                font-weight: 500 !important;
                display: block;
                /* font-size: 14px; */
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="radio"][id^="cb"] {
            }

            .check_img > ul > li > label2 {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label2:before {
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

            label2 img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label2 {
                border-color: #ddd;
            }

            :checked + label2:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label2 img {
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

            .color{
                color: red;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;}
            label2{
                color: black;
            }
            .chk{
                width: 12%;
                font-size: 9px;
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
                font-size: 12px;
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

            input[type="number"] {
                -moz-appearance: textfield;
            }
            .qtyss{
                color: green;
            }
            .table-striped{
                background: #f7f7f7!important;
            }
            .color{
                color: red;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;}
            label2{
                color: black;
            }
            .chk{
                width: 12%;
                font-size: 9px;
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
                font-size: 12px;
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

            input[type="number"] {
                -moz-appearance: textfield;
            }
            .qtyss{
                color: green;
            }
            .table-striped{
                background: #f7f7f7!important;
            }

            /*.col-md-1 {*/
            /*    width: 12%;*/
            /*}*/
        </style>
        <style>
            .form-control {
                background-color: #F7F7F9 !important;
            }    .select2 {
                     background-color: #F7F7F9 !important;
                 }
            td{
                background: #F7F7F9 !important;
            }
            .selected-checkbox {
                /*background-color: yellow !important;*/
                /*opacity: 0.5;*/
                color: #0400ff !important;
                font-weight: bolder !important;
            }
        </style>
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

        <!-- Modal for Dieline Images -->

        @if(checkUserRoles("admin","supervisor"))
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <form id="myForm" action="{{ url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id) }}"
                              method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            {{ method_field('put') }}
                            <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                                <div style="margin-bottom: 10px;">
                                    <div
                                        style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                        <div style="margin-right: 1rem;">
                                            <h4 style="height:0;margin:0;font-weight: bolder;">Order #
                                                {{ $order_taking->order_ref }}</h4>
                                        </div>
                                        <img src="/img/qr.png" alt="QR code" style="height:50px;">
                                    </div>
                                </div>
                                <hr style="margin-top: 0;">
                                @include('vendor.voyager.us_customer_order_leatest.include.logs-detail-table')
                                @php
                                    $pricesplit = 1;
                                    $enable=1
                                @endphp
                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-page-alert')
                                @php
                                    $enable=0;
                                @endphp
                                <table class="table table-striped fulltable" id="myTable">

                                    <tbody id="acc_table">
                                    @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                                        <tr class="count " data="{{$key11}}" data-id="{{$order_detail->id}}" data-linked-child="{{ $order_detail->linked_query_detail_id ? 1 : 0 }}">
                                            <td>
                                                <div class="MuiBox-root css-1opm0co"
                                                     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                    <div class="MuiBox-root css-70qvj9"
                                                         style="height: 50px;">
                                                        <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                            Projects {{$key11+1}}</h5></div>

                                                </div>
                                                @php
                                                    $response=$order_detail->sinalite_detail;
                                                    // dd($response);
                                                @endphp
                                                @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                                <div class="project-linked-quotes-row hide-on-collapse"
                                                     style="display: flex; justify-content: flex-end; padding: 0 20px 8px;">
                                                    @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-pricing-block')
                                                </div>
                                                @include('vendor.voyager.us_customer_order_leatest.manage.price_calulate_sku')
                                                @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                            </td>
                                        </tr>

                                    @endforeach

                                    </tbody>
                                </table>


                                @if(Auth::user()->hasRole('manager'))
                                    <input type="hidden" name="savestatus" value="1">
                                @endif
                                @if($order_taking->status_order < 4)
                                <div class="col-md-12">
                                    <button type="button" data-status="3"
                                            data-url="{{ url("admin/us-customer-order-latests/calculate_price/{$order_taking->id}/manage") }}"
                                            class="btn btn-primary saveForm">{{ "Proceed to Pending Supervisor" }}</button>
                                    <button type="button" data-status="4"
                                            data-url="{{ url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id) }}"
                                            class="btn btn-success saveForm">{{ "Create Quote" }}</button>
                                </div>
                                    @endif
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

        @include('vendor.voyager.us_customer_order_leatest.dielinemodal')
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>

        <input type="hidden" id="queryStatus" value="{{$order_taking->status_order}}">
        <input type="hidden" id="queryStatusCheckUrl"
               value="{{url("admin/us-customer-order-latests/check-query-status/{$order_taking->id}")}}">
        <input type="hidden" id="isAdmin" value="{{checkUserRoles("admin") ? 1 : 0}}">
        <input type="hidden" id="isManager" value="{{@$manager ? 1 : 0}}">
        @endif

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-widgets-js')

    <script>

        const queryStatus = parseInt(document.getElementById("queryStatus").value)
        const isManager = parseInt(document.getElementById("isManager").value)
        const isAdmin = parseInt(document.getElementById("isAdmin").value)
        const queryStatusCheckUrl = document.getElementById("queryStatusCheckUrl").value

        $(document).on("click", ".saveForm", async function (e) {
            e.preventDefault()
            if (isManager) {
                if(suggestedPriceLessThan20Percent()){
                    return false
                }
            }
            const form = $('#myForm')
            form.attr("action", $(this).data("url"))
            const status = parseInt($(this).data("status"))
            const response = await $.get(queryStatusCheckUrl)
            if (parseInt(response) === 4) {
                if (isAdmin) {
                    const isConfirm = confirm("Some one is already make the Quote, Do you want to replace Prices")
                    if (isConfirm) {
                        submitForm(form)
                    }
                } else {
                    alert("Your Quote is already in Quote Created")
                }
            } else if (parseInt(response) === 3) {
                if (isAdmin) {
                    const isConfirm = confirm("Are you sure to want to submit?")
                    if (isConfirm) {
                        submitForm(form)
                    }
                } else {
                    if (status === 3) {
                        alert("Your Quote is already in Pending Supervisor")
                    } else {
                        const isConfirm = confirm("Quote has been sent in Pending Supervisor from CEO\nDo you want to send it in Quote Created?")
                        if (isConfirm) {
                            submitForm(form)
                        }
                    }
                }
            } else {
                const isConfirm = confirm("Are you sure to want to submit?")
                if (isConfirm) {
                    submitForm(form)
                }
            }
        })

        function submitForm(form) {
            form.submit();
        }

        function suggestedPriceLessThan20Percent() {
            let project = 0;
            let projectCountArr = [];
            for (let i = 0; i <= 99; i += 3) {
                projectCountArr.push(i);
            }
            let tierNo = 0
            let isMinimum = false;
            $(".suggested-unit-price").each(function (index) {
                if (projectCountArr.includes(index)) {
                    project++
                    tierNo = 1
                } else {
                    tierNo++;
                }


                const cost = $(this).val()
                const tier = $(this).data("number")
                const calculatedPrice = $(this).closest("tr.count").find(`.calculated-unit-price${tier}`).val()
                const minimum = calculatedPrice - (calculatedPrice * 0.2)
                if (cost < minimum) {
                    alert(`Project ${project}, Tier ${tierNo}\nPrice Can't be less than 20%`)
                    isMinimum = true
                    return false
                }
            });
            return isMinimum
        }



        $('#dieline').on('shown.bs.modal', function (event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var file_A = button.data('file');
            var job_name = button.data('job_name');
            var area = button.data('area');
            let img = '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';
            img = img + '<a  href="' + file_A + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + file_A + '" ><div class="carousel-caption" > <h3 style="color: black">' + job_name + '</h3> <h3 style="color: black">Area: ' + area + '</h3> </a></div> </div>';
            img = img + '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            $("#asslide").html(img);
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);
        });

        $(document).ready(function () {
            var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(function (checkbox) {
                if (checkbox.checked) {
                    console.log('ok');
                    var label = checkbox.closest('label');
                    if (label) {
                        label.classList.add('selected-checkbox');
                    }
                }
            });


        });

            $(document).on('change keyup','.suggested-unit-price',function () {
                let cost = $(this).val();
                const tier = $(this).data("number")
                // if(isManager){
                //     const calculatedPrice = $(this).closest("tr.count").find(`.total_sku${tier}`).val()
                //     const minimum = calculatedPrice - (calculatedPrice * 0.2)
                //     if(cost < minimum){
                //         alert("Price Can't be less than 20%")
                //         $(this).val(minimum.toFixed(3))
                //         cost = minimum.toFixed(3)
                //     }
                // }
                const qty_main = 'qty'+tier+'_main'
                const price_main = 'price'+tier+'_main'
                const shipment_cost = 'shipment_cost'+tier
                var weight = $(this).closest('table').find(`.weight_single`).val();
                var price = $(this).closest('table').find(`.${qty_main}`).val();
                $(this).closest('table').find(`.${price_main}`).val((cost * price).toFixed(3));
                $(this).closest('table').find(`.${shipment_cost}`).val(((cost / weight) * 1000).toFixed(0));
            });

        $(document).on('keyup', '.no_of_sku', function () {
            $(this).closest('tr').find('.countsku').remove();
            var number = $(this).val();
            var text = $('#sku').html();
            var x = 1;
            while (x < number) {
                $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td>' + text + '</td></tr>');
                x = x + 1;
            }
            var text = $(this).closest('tr').find('.project_name').val();
            $(this).closest('tr').find('.sku_name').val(text);

        });

        $(document)
            .off('change.linkedSupervisorQuote', '.linked-supervisor-quote-select')
            .on('change.linkedSupervisorQuote', '.linked-supervisor-quote-select', function () {
                var $select = $(this);
                if ($select.data('skip-ajax') || $select.data('ajax-in-progress')) {
                    return;
                }

                var quoteId = $select.attr('data-quote-id') || $select.data('quote-id');
                var linkedQuoteId = $select.val() || '';
                var previousValue = $select.attr('data-previous-value') || '';
                var $status = $('#linked_supervisor_quote_status_' + quoteId);
                var csrftoken = $('meta[name="csrf-token"]').attr('content');
                var linkUrl = @json(url('admin/us-customer-order-latests'));

                if (!quoteId || String(linkedQuoteId) === String(previousValue)) {
                    return;
                }

                $select.data('ajax-in-progress', true);
                if ($status.length) {
                    $status.text('Saving link...');
                }

                $.ajax({
                    url: linkUrl + '/' + quoteId + '/link-supervisor-quote',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: csrftoken,
                        linked_supervisor_quote_id: linkedQuoteId
                    },
                    headers: {
                        'X-CSRF-TOKEN': csrftoken
                    },
                    success: function (response) {
                        $select.attr('data-previous-value', linkedQuoteId || '');
                        if (response.linked_quote_id && response.linked_quote_ref) {
                            $status.html(
                                'Currently linked with <a target="_blank" href="' + linkUrl + '/' +
                                response.linked_quote_id + '">' + response.linked_quote_ref + '</a>'
                            );
                        } else {
                            $status.text('Select a quote to link instantly (AJAX)');
                        }
                        if (typeof toastr !== 'undefined') {
                            toastr.success(response.message || 'Linked successfully');
                        } else {
                            alert(response.message || 'Linked successfully');
                        }
                    },
                    error: function (xhr) {
                        var message = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Failed to link quote';
                        $select.data('skip-ajax', true);
                        $select.val(previousValue).trigger('change');
                        $select.data('skip-ajax', false);
                        if ($status.length) {
                            $status.text(message);
                        }
                        if (typeof toastr !== 'undefined') {
                            toastr.error(message);
                        } else {
                            alert(message);
                        }
                    },
                    complete: function () {
                        $select.data('ajax-in-progress', false);
                    }
                });
            });

    </script>

@stop
