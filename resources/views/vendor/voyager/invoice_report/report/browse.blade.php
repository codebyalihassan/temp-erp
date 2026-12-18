@extends('voyager::master')

@php  $invoice_report=new App\InvoiceReport(); @endphp
@can('read',$invoice_report)
    @section('css')
        <style>
            ul#accordion {
                list-style-type: none;
                margin: 0;
                padding: 0;
            }

            ul#accordion li {
                background-color: #ebebf7;
                padding: 1em;
                margin: 0.5em;
                border-radius: 10px;
                box-shadow: rgba(17, 17, 26, 0.1) 0 4px 16px, rgba(17, 17, 26, 0.05) 0 8px 32px;
            }

            ul#accordion label {
                display: flex;
                align-items: center;
                justify-content: space-between;
                cursor: pointer;
                font-size: 1.125rem;
                font-weight: bold;
                width: 100%;
                padding: 0.5em;
            }

            .tab-text {
                background-color: #4b5ec4;
                color: white;
                padding: 5px 10px;
                border-radius: 5px;
                font-weight: bold;
            }

            ul#accordion input[type="radio"] {
                display: none;
            }

            ul#accordion aside {
                padding-top: 10px;
                width: 100%;
                /*max-height: 0;*/
                overflow: hidden;
                /*transition: max-height 300ms ease-in-out;*/
            }

            ul#accordion input[type="radio"]:checked + aside {
                /*max-height: 400px;*/
            }

            .invoice_details {
                margin: 10px 0;
                padding: 10px 0;
            }

            .invoice_details ul {
                padding: 0px !important;
            }

            .invoice_details li {
                padding: 10px;
                margin-bottom: 10px;
                font-size: 18px;
                font-weight: 300;
                list-style-type: none;
                /*box-shadow: rgba(149, 157, 165, 0.2) 0 8px 24px;*/
            }

            table.detail-table tr th:nth-child(2) {
                font-weight: bold;
            }

            .list-part {
                display: flex;
                flex-direction: column;
                gap: 15px;
            }

            .checkbox-container {
                display: flex;
                align-items: center;
                margin-bottom: 10px;
            }

            .checkbox-label {
                margin-left: 10px;
                font-weight: bold;
                color: #333;
            }

            .styled-checkbox {
                appearance: none;
                width: 20px;
                height: 20px;
                border: 2px solid #333;
                border-radius: 3px;
                display: inline-block;
                position: relative;
                vertical-align: middle;
                cursor: pointer;
            }

            .styled-checkbox:checked {
                background-color: #333;
                border: 2px solid #333;
            }

            .styled-checkbox:checked::after {
                content: '\2713';
                font-size: 14px;
                color: #fff;
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
            }
        </style>
    @endsection
    @section('page_header')
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-7" style="margin-bottom: 0">
                <p class="page-title">
                    <i class="voyager-news"></i>
                    Invoice
                </p>
                @if($showApproveButton)
                    <button type="button" class="btn btn-success" data-toggle="modal" data-target="#complete-invoice">
                        Clear
                    </button>
                @endif
            </div>
            <div class="col-md-5" style="margin-bottom: 0">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
        {!! showColorWingTag(@$invoice->customer->company_id) !!}
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="row" style="display:flex; justify-content: space-between">
                                    <div class="col-md-6">
                                        <a href="{{$showInvoiceSummary ? route('get-invoice-data',['id'=>$invoice->id,'type'=>'invoice']) : "#"}}"
                                           class="{{$showInvoiceSummary ? "load-data" : "not-redirect"}}"><h3>Invoice: {{$invoice->id}}</h3></a>
                                        <div>
                                            <h5>Status:
                                                <span
                                                    style="font-weight: bold">{{$invoice->status == 2 ? 'Approved' : 'Cancelled'}}</span>
                                            </h5>
                                            @if($showInvoiceSummary)<h5>Query Ref:
                                                @if($invoice->po_num == 'manual')
                                                    <span style="font-weight: bold;">Manual</span>
                                                @else
                                                    <a target="_blank"
                                                       href="{{url('/admin/us-customer-order-latests').'/'.$invoice->po_num}}"
                                                       style="font-weight: bold;text-decoration: none">{{@$invoice->querymain->order_ref}}
                                                    </a>
                                                @endif
                                            </h5>
                                            <h5>Payment Status:
                                                <span style="font-weight: bold">
                                                    <span
                                                        style="background-color: {{$invoice->payment == "not" ? "#ff002f" : ($invoice->payment == "partially" ? "#ffac00" : "#115400")}}; color: white; padding: 4px 8px; border-radius: 4px;">{{ucfirst($invoice->payment). "Paid"}}</span>
                                                </span>
                                            </h5>
                                                @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div
                                            style="width: 60%; padding: 10px;float: right; display: flex;box-shadow: #ebebf7 0 0 0 3px;border-radius: 10px">
                                            <table class="detail-table" style="width:100%">
                                                <tr>
                                                    <th>Customer:</th>
                                                    <th style="text-align: right">{{@$invoice->customer->company_name}}</th>
                                                </tr>
                                                <tr>
                                                    <th>Date:</th>
                                                    <th style="text-align: right">{{date('m-d-Y',strtotime($invoice->date))}}</th>
                                                </tr>
                                                <tr>
                                                    <th>SalesPerson:</th>
                                                    <th style="text-align: right">{{$invoice->sale_person}}</th>
                                                </tr>
                                                <tr>
                                                    <th>Ship Via:</th>
                                                    <th style="text-align: right">{{$invoice->ship_via}}</th>
                                                </tr>
                                            </table>

                                        </div>
                                    </div>
                                </div>
                                @if(@$orders)
                                    <div class="row" style="">
                                        <div class="col-md-10">
                                            @if(count($packing_ids))
                                                <a href="{{route('get-invoice-data',['id'=>json_encode($packing_ids),'type'=>'all_packing'])}}"
                                                   class="load-data"><h3>All Packing lists</h3></a>
                                            @endif
                                        </div>

                                        <div class="col-md-2">
                                            <div class="checkbox-container">
                                                <input type="checkbox" id="expandAll" class="styled-checkbox">
                                                <label for="expandAll" class="checkbox-label">Expand All</label>
                                            </div>
                                        </div>

                                    </div>
                                @endif
                                <ul id="accordion">
                                    @foreach($orders as $key => $detail)
                                        <li class="row">
                                            <div class="col-md-11">
                                                <span
                                                    style="font-weight: bold">{{$detail["order"]['name']}}</span>
                                            </div>
                                            <div class="col-md-1">
                                                <button style="margin-bottom: 0;background: none;border: none"
                                                        data-toggle="collapse" data-target="#collapse-order-{{$key}}">
                                                    <span class="voyager-angle-down"></span>
                                                </button>
                                            </div>
                                            <div class="col-md-4 list-part">
                                                    <span>
                                                        <a href="{{route('get-invoice-data',['id'=>$detail["order"]['id'],'type'=>'order'])}}"
                                                           class="load-data" style="margin-bottom: 0">
                                                            <span class="tab-text">Order</span>
                                                        </a>
                                                        <span
                                                            style="font-weight: bold;">{{$detail["order"]['ref']}}</span>
                                                    </span>

                                                {!! $detail["order"]['status'] !!}
                                                @if(@$detail['delivery_time']['status'])
                                                    <span
                                                        style="font-weight: bold;margin-left: 10px">{{$orders['delivery_time']['data']}}</span>
                                                @endif
                                            </div>

                                            @if($detail["pdf"])
                                                <div class="col-md-4 list-part">
                                                <span>
                                                    <a href="{{route('get-invoice-data',['id'=>$detail["pdf"]['id'],'type'=>'artwork'])}}"
                                                       class="load-data" style="margin-bottom: 0">
                                                        <span class="tab-text">Artwork</span>
                                                    </a>
                                                    <span style="font-weight: bold;">{{$detail["pdf"]['id']}}</span>
                                                </span>
                                                    {!! $detail["pdf"]['status'] !!}
                                                </div>
                                            @endif
                                            @if($detail["packing_list"])
                                                <div
                                                    class="col-md-4 list-part">
                                                    <span>
                                                        <a href="{{route('get-invoice-data',['id'=>$detail["packing_list"][0]['id'],'type'=>'packing']).'?order_id='.$detail["order"]["id"]}}"
                                                           class="load-data">
                                                            <span class="tab-text">Packing List</span>
                                                        </a>

                                                    <span
                                                        style="font-weight: bold;">{{$detail["packing_list"][0]['ref']}}</span>
                                                    </span>
                                                    {!! $detail["packing_list"][0]['status'] !!}
                                                </div>
                                            @endif

                                            <div id="collapse-order-{{$key}}" class="collapse collapse-order">
                                                <div class="col-md-8">
                                                    <p>Order Type: <span
                                                            style="font-weight: bold;">{{$detail["order"]['type']}}</span>
                                                    </p>
                                                    <p>Shipment Address: <span
                                                            style="font-weight: bold;">{{$detail["order"]["address"]}}</span>
                                                    </p>
                                                    <p>Shipment Status:{!! $detail["order"]["shipment"] !!}</p>
                                                    <p>Country:
                                                        @if($detail["order"]["country"]==1)
                                                            <img class="imgclassmain" src="/images/pakistan.png"
                                                                 width="40px" height="25px"
                                                                 style="border: 1px solid black;margin-left: 10px">
                                                        @elseif($detail["order"]["country"]==2)
                                                            <img class="imgclassmain" src="/images/china.png"
                                                                 width="40px" height="25px"
                                                                 style="border: 1px solid black;margin-left: 10px">
                                                        @elseif($detail["order"]["country"]==3)
                                                            <img class="imgclassmain" src="/images/usa.png"
                                                                 width="40px"
                                                                 height="25px"
                                                                 style="border: 1px solid black;margin-left: 10px">
                                                        @endif
                                                    </p>
                                                </div>
                                                <div class="col-md-4">
                                                    @foreach($detail["packing_list"] as $pkl)
                                                        <p><a style="font-weight: bold;color: black"
                                                              href="{{route('get-invoice-data',['id'=>$pkl['id'],'type'=>'packing']).'?order_id='.$detail["order"]["id"]}}"
                                                              class="load-data">{{$pkl["ref"]}}</a>: {!! $pkl["status"] !!}
                                                        </p>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6" id="secondDiv">
                    </div>
                </div>
            </div>
        </div>
        @if($showApproveButton)
            <div class="modal fade" id="complete-invoice">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal"
                                    aria-label="Close">
                                <span aria-hidden="true"></span></button>
                            <h4 class="modal-title alert alert-warning"
                                style="text-align: center;margin-bottom: 0px">
                                <strong style="font-weight: bold">Note!</strong> Are you sure to want to Clear this
                                Invoice.
                            </h4>
                        </div>
                        <div class="modal-body">
                            <form action="{{url('admin/invoice-reports/'.$invoice->id)}}"
                                  method="post" enctype="multipart/form-data">
                                {{csrf_field()}}
                                {{method_field('put')}}
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default pull-left"
                                            data-dismiss="modal">Close
                                    </button>
                                    <button type="submit" class="btn btn-primary">Yes I'm Sure</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endsection
    @section('javascript')
        <script>
            $(document).ready(function () {
                $('.load-data').click(function (e) {
                    e.preventDefault()
                    let url = $(this).attr('href')
                    loadData(url);
                })
                $('#expandAll').change(function () {
                    // Toggle the collapse state based on the checkbox checked status
                    $('.collapse-order').collapse(this.checked ? 'show' : 'hide');
                });
            })
            $(document).on('click', '.not-redirect', function (e) {
                e.preventDefault()
            })

            $('body').on('click', '.packing-detail', function () {
                let url = $(this).data('url');
                loadDataForPackingList(url)
            })

            function loadData(url) {
                $.ajax({
                    url: url,
                    type: "GET",
                    success: function (response) {
                        if (response.includes("</div>")) {
                            $("#secondDiv").empty();
                            $("#secondDiv").append(response);
                        } else {
                            toastr.info(response);
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("AJAX request failed with status:", status);
                    }
                });
            }

            function loadDataForPackingList(url) {
                $.ajax({
                    url: url,
                    type: "GET",
                    success: function (response) {
                        if (response.includes("</div>")) {
                            $("#packing-detail-body").empty();
                            $("#packing-detail-body").append(response);
                        } else {
                            toastr.info(response);
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("AJAX request failed with status:", status);
                    }
                });
            }
        </script>

    @endsection

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
