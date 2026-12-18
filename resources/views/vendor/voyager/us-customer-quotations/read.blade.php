@extends('voyager::master')

@php  $biocosoutward=App\Models\UsCustomerQuotation::first(); @endphp
@can('read',$biocosoutward)




@section('page_header')

    <div class="col-md-12">
        <h1 class="page-title" id="page-title1">
            {{--<i class=""></i> {{ __('voyager::generic.viewing') }}--}}

            <a href="{{URL::previous()}}" id="butn" class="btn btn-warning customBtn">
                <span class="voyager-list"></span>&nbsp;
                {{ __('voyager::generic.return_to_list') }}
            </a>
        </h1>
        <button class="btn btn-success" id="butna1" onclick="myFunction()">Print</button>

            <a href='{{url("admin/us-customer-quotations/{$quotation->id}/download_pdf")}}' id="butna2" class="btn btn-warning des" >
                <i class="voyager-eye"></i> <span>Download Pdf</span>
            </a>

    </div>

    <script>
        function myFunction() {
            window.print();
        }
    </script>

    <style>
        .inv_proceed{
            font-weight: 500!important;
            background: red;
            color: white;
            padding: 16px 23px;
            border-radius: 5px;
        }
        .bt{
            border-bottom: 0px!important;
            border-top: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .bt0{
            border-bottom: 0px!important;

            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }

        .bttp0{
            border-bottom: 0px!important;
            border-top: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .tp0{

            border-top: 0px!important;
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        .all0{

            border: 0px!important;
            border: 2px solid;
            height: 5px;
            margin-bottom: 0px!important;
        }
        .all0tc{

            border: 0px!important;
            border: 2px solid;
            height: 5px;
            margin-bottom: 0px!important;
        }
        .allok{
            border: 2px solid;
            height: 40px;
            margin-bottom: 0px!important;
        }
        @media print {
            @page{margin: 0px  }
            html,body{/*margin: 1.6cm;*/
                width: 235mm;
                height: 297mm;
                /*height: 282mm;*/
                /*font-size: 12px;*/
                background: #FFF;
                overflow:visible;
            }
            #bodyprint{
                width: 100% ;
                height: auto;
                margin-top: 0px;


            }
            #butn{
                display: none;
                position: absolute;
            }
            #butna1{
                display: none;
                position: absolute;
            }
            #butna2{
                display: none;
                position: absolute;
            }
            #butna3{
                display: none;
                position: absolute;
            }
            #butna4{
                display: none;
                position: absolute;
            }
            #butna5{
                display: none;
                position: absolute;
            }
            #butna6{
                display: none;
                position: absolute;
            }
            .voyager .app-footer {
                opacity: .7;
                color: #353d47;
                width: 100%;
                text-align: right;
                padding: 10px 0;
                background: #fff;
                left: 0;
                display: none;
            }
            #page-title1 {
                padding-top: 0px;
                height: 0px;
                margin-top: 0px;
                display: none;
                position: absolute;
            }

        }.bold{
             font-weight: bold;
         }
        .row>[class*=col-] {
              margin-bottom: 0px!important;
          }.voyager .table>thead>tr>th {
               border-color: #eaeaea;
               /*background: #0a568c;*/
                background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;
            color: white!important;
            color: white;
           }b, optgroup, strong {
                font-weight: bold;
            }
    </style>
@stop

@section('content')
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-1 col-sm-1 col-xs-1"></div>

            <div class="col-md-10 col-sm-10 col-xs-10">
                <div class="panel panel-bordered">
                    <div class="panel-body" style="border: 2px solid;border-radius: 5px">
                        <div class="row">
                            <div class="col-md-6 col-sm-6 col-xs-6">
                                <img src="{{asset('./images/newlogo.jpeg')}}" style="max-width: 100%;filter: contrast(100%)">
                                @php
                                    $company=\App\CompanyDetail::find(1);
                                @endphp
                                {{--            <img src="{{url('images/newlogo247.png')}}" style="max-width: 100%;filter: contrast(100%)">--}}
                                {{--            <p style="margin-bottom: 0px;font-weight: bold">{{"PRINT247 "}}</p>--}}
                                <p style="margin-bottom: 0px">{{$company->address_line1}}</p>
                                <p style="margin-bottom: 0px">{{$company->address_line2}}</p>
                                <p style="margin-bottom: 0px">Phone: {{$company->phone}}</p>
                                <p style="margin-bottom: 0px">Direct: {{$company->direct}}</p>
                                <p>Website: {{$company->website}}</p>
                            </div>
                            <div class="col-md-6 col-sm-6 col-xs-6" style="text-align: right">
                                <h4 >
                                    @if($quotation->inv_type == 'commercial')
                                        <span class="font-weight-bold text-success">{{'COMMERCIAL INVOICE'}}</span>
                                    @elseif(@$quotation->inv_type == 'estimate')
                                        <span class="font-weight-bold text-success">{{'ESTIMATE INVOICE'}}</span>
                                    @endif
                                </h4>
                                <div><b>Date</b> <span>{{date("m-d-Y",strtotime($quotation->date))}}</span></div>
                                <div><b>Invoice#</b> <span>{{$quotation->quot_ref}}</span></div>
                                <div><b>Customer ID</b> <span>{{sprintf('%05d',$quotation->customer->id)}}</span></div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="col-md-4 col-sm-4 col-xs-4">

                                <div><p style="font-size:15px;color: white!important; background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;">Bill To</p></div>
                                <ul style="list-style-type:none;padding-left: 0px ">
                                    <li>{{$quotation->customer->name}}</li>
                                    <li>{{$quotation->customer->company_name}}</li>
                                    <li>{{$quotation->customer->address}}</li>
                                    <li>{{$quotation->customer->city." ".$quotation->customer->state." ".$quotation->customer->zipcode}}</li>
                                    <li>{{$quotation->customer->phone_no}}</li>
                                </ul>
                            </div>
                            <div class="col-md-1 col-sm-1 col-xs-1"></div>
                            <div class="col-md-4 col-sm-4 col-xs-4">
                                <div><p style="font-size:15px; color: white!important;background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;color: white">Ship To</p></div>
                                <ul style="list-style-type:none;padding-left: 0px ">
                                    @if($quotation->ship_to == null)
                                        <li>{{$quotation->customer->name}}</li>
                                        <li>{{$quotation->customer->company_name}}</li>
                                        <li>{{$quotation->customer->address}}</li>
                                        <li>{{$quotation->customer->city." ".$quotation->customer->state." ".$quotation->customer->zipcode}}</li>
                                        <li>{{$quotation->customer->phone_no}}</li>
                                    @else
                                        <li>{{$quotation->customer_ship_to->name}}</li>
                                        <li>{{$quotation->customer_ship_to->company_name}}</li>
                                        <li>{{$quotation->customer_ship_to->address}}</li>
                                        <li>{{$quotation->customer_ship_to->city." ".$quotation->customer_ship_to->state." ".$quotation->customer_ship_to->zipcode}}</li>
                                        <li>{{$quotation->customer_ship_to->phone_no}}</li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 col-sm-12 col-xs-12">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                    <tr>
                                        <th>SALESPERSON</th>
                                        <th>P.O.#</th>
                                        <th>DELIVERY DATE</th>
                                        <th>SHIP VIA</th>

                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td>{{$quotation->sale_person}}</td>
                                        <td>{{$quotation->po_num}}</td>
                                        <td>{{date('m-d-Y',strtotime($quotation->expected_delivery_date))}}</td>
                                        <td>{{$quotation->ship_via}}</td>
                                    </tr>

                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 col-sm-12 col-xs-12">
                                <table class="table table-striped table-bordered">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th width="600px">DESCRIPTION</th>
                                        <th width="150">QTY</th>
                                        <th width="150">UNIT PRICE</th>
                                        <th width="150">TOTAL</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($quotation->quotation_detail as $key=> $detail)
                                    <tr>
                                        <td>{{$key+1}}</td>
                                        <td><p class="bold" style="margin-bottom: 0px;">@php print_r($detail->s_heading) @endphp</p>
                                           <p style="margin-left: 10px;margin-bottom: 0px;"> @php print_r($detail->s_detail) @endphp </p>
                                        </td>
                                        <td>{{($detail->unit_quantity)}}</td>
                                        <td>{{($detail->unit_price)}}</td>
                                        <td>{{$quotation->customer->currency->symbol}} {{($detail->line_total)}}</td>
                                    </tr>
                                    @endforeach
                                    @for($i=0;$i<=1;$i++)
                                        <tr>
                                            <td></td>
                                            <td>
                                            </td>
                                            <td></td>
                                            <td></td>
                                            <td>-</td>
                                        </tr>
                                    @endfor

{{--                                    <tr>--}}
{{--                                        <td></td>--}}
{{--                                        <td></td>--}}
{{--                                        <td><h4 >Sub Total</h4></td>--}}
{{--                                        <td></td>--}}
{{--                                        <td><h4>$ {{$quotation->sub_total}}</h4></td>--}}
{{--                                    </tr>--}}
{{--                                    <tr>--}}
{{--                                        <td></td>--}}
{{--                                        <td></td>--}}
{{--                                        <td><h4 >Tax</h4></td>--}}
{{--                                        <td>{{$quotation->tax_per}}%</td>--}}
{{--                                        <td><h4>$ {{$quotation->tax}}</h4></td>--}}
{{--                                    </tr>--}}
{{--                                    <tr>--}}
{{--                                        <td></td>--}}
{{--                                        <td></td>--}}
{{--                                        <td><h4 >Total</h4></td>--}}
{{--                                        <td></td>--}}
{{--                                        <td><h4>$ {{$quotation->total}}</h4></td>--}}
{{--                                    </tr>--}}

                                    </tbody>
                                </table>
                                <div class="row">
                                    <div class="col-md-6 col-sm-6 col-xs-6">
                                        <h4>Terms:</h4>
                                        <ul style="list-style-type:none;padding-left: 10px ">
                                            @if(is_null($quotation->terms) == false)
                                                @foreach(json_decode(@$quotation->terms) as $term)
                                                    <li>{{$term}}</li>
                                                @endforeach
                                            @endif
                                        </ul>
                                    </div>
                                    <div class="col-md-6 col-sm-6 col-xs-6">
                                        <table class="table table-bordered">
                                            <tr>
                                                <th><span contenteditable>Sub Total</span></th>
                                                <td style="text-align: right"><h4>{{$quotation->customer->currency->symbol}} {{$quotation->sub_total}}</h4></td>
                                            </tr>
                                            @if($quotation->tax > 0)
                                            <tr>
                                                <th><span contenteditable>Tax {{$quotation->tax_per}}%</span></th>
                                                <td style="text-align: right"><h4 contenteditable>{{$quotation->customer->currency->symbol}} {{$quotation->tax}}</h4></td>
                                            </tr>
                                            @endif
                                            @if($quotation->discount_amount > 0)
                                            <tr>
                                                <th><span contenteditable>Discount </span></th>
                                                <td style="text-align: right"><h4 contenteditable>{{$quotation->customer->currency->symbol}} {{$quotation->discount_amount}}</h4></td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <th><span contenteditable>Total</span></th>
                                                <td style="text-align: right"><h4>{{$quotation->customer->currency->symbol}} {{$quotation->total}}</h4></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                            </div>
                        </div>


                        <div class="row">
                            <div class="col-md-12 col-sm-12 col-xs-12">
                                <hr>
                            </div>
                        </div>
                        @php
                            $banks=\App\Bank::find($quotation->banks);
                        @endphp


                        <div class="row">
                            <div class="col-md-6 col-sm-6 col-xs-6">
                                <h4>Account Info ({{@$banks->name}})</h4>
                                <p>Account Title: <b>{{@$banks->account_title}}</b></p>
                                <p>Account Number: <b>{{@$banks->account_number}}</b></p>
                            </div>
                            <div class="col-md-6 col-sm-6 col-xs-6">
                                <h4>Routing Numbers:</h4>


                                <p><b>{{@$banks->routing_number_ach}}</b> - Paper & Electric</p>

                                <p><b>{{@$banks->routing_number_wire}}</b> - Wires</p>




                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 col-sm-12 col-xs-12">
                                <h4 style="text-align: center">Thanks For Your Business</h4>
                            </div>
                        </div>

{{--                        <div class="row">--}}
{{--                            <div class="col-md-12 col-sm-12 col-xs-12">--}}
{{--                                <p style="margin: 0px">Please Detach the Portion below and return it with your Payment.</p>--}}
{{--                                <div style="border-bottom: 2px dotted"></div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-md-12 col-sm-12 col-xs-12">--}}

{{--                                <h4 style="text-align: center;margin-top: 10px">Make All Checks Payable To <br> [Your Company name].</h4>--}}

{{--                            </div>--}}
{{--                        </div>--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-md-6 col-sm-6 col-xs-6">--}}
{{--                                <p>Company Name</p>--}}
{{--                                <p>Company Address</p>--}}
{{--                                <p>[City St Zip]</p>--}}
{{--                                <p>Phone: [000 0000 0000]</p>--}}
{{--                                <p>Website:</p>--}}
{{--                            </div>--}}
{{--                            <div class="col-md-6 col-sm-6 col-xs-6" style="text-align: right">--}}
{{--                                <div>Date <span>23-12-2021</span></div>--}}
{{--                                <div>Invoice <span>[03354]</span></div>--}}
{{--                                <div>Customer ID <span>[12365]</span></div>--}}

{{--                            </div>--}}

{{--                        </div>--}}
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
        $(document).keypress(
            function(event){
                if (event.which == '13') {
                    event.preventDefault();
                }
            });

    </script>
    <script>
        $('#send_for_approval').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes




            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to send this quotation ' + ref_no +' for approval');
            modal.find('.modal-body #quotation_id').val(id);
        });



    </script>

@stop
