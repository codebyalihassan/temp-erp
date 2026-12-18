@extends('voyager::master')

@section('page_header')

    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-12" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-documentation"></i>
                    Creating Payment Link
                </p>

                {{--                <a href="{{url('admin/eforms/')}}" class="btn btn-success">--}}
                {{--                    <i class="voyager-plus"></i> <span>{{'Go Back' }}</span>--}}
                {{--                </a>--}}


            </div>

        </div>



    </div>

@stop
@section('css')
    <style>
        .color{
            color: red;
        }
        /*progress bar setting*/
        .prog_set{
            padding-left: 0px;
            padding-right: 0px;
            padding-top: 1px;
            margin-bottom: 0;
            margin-top: 4px;
        }
        .progress, .progress>.progress-bar, .progress .progress-bar, .progress>.progress-bar .progress-bar {
            border-radius: 7px;
        }
        #progress0{
            background-color: #0aacff;
        }
    </style>
@stop

@section('content')
    <div class="container">
        <div class="row">

            <div class="panel panel-bordered">
                <div class="panel-body">

                    <form method="POST" action="{{url('admin/estimatecreatepaymentlink/')}}" enctype="multipart/form-data">
                        @csrf
                        <legend class="" style="text-align: center">Payment Link</legend>


                        <div class="form-row col-md-12">


                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name" style="color: black">Customer Invoice#:<span class="color">*</span></label>
                                    <h4>
                                        @if(@$invoice_no) {{$invoice_no}} @else {{@$invoice->inv_ref}} @endif
                                    </h4>

                                    <input type="hidden" class="form-control" id="" @if(@$invoice_no) value="{{$invoice_no}}" @else value="{{@$invoice->inv_ref}}" @endif name="invoice_no"  readonly>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" style="color: black" for="name">Tracking iD:<span class="color">*</span></label>
                                    <div>
                                        @php
                                            echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",@$invoice->id+1)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                        @endphp
                                    </div>
                                </div>
                            </div>



                        </div>




                        <div class="form-row col-md-12">

                            <div class="form-group col-md-4">
                                <label for="" style="color: black">Customer Name:</label>
                                <input type="text" class="form-control" id="" @if(@$invoice) value="{{$invoice->customer->company_name}}"  @endif name="customer_name"  readonly>
{{--                                <input type="hidden" class="form-control" id="" @if(@$customer_id) value="{{$customer_id}}" @else value="{{@$invoice->customer_id}}" @endif name="customer_id">--}}

                            </div>

                            <div class="form-group col-md-2">
                                <label for="" style="color: black">Invoice Amount($):</label>
                                <input type="number"  class="form-control" max="{{$invoice->total}}" id="invoice_amount" @if(@$invoice_amount) value="{{$invoice_amount}}" @else value="{{@$invoice->total}}" @endif name="invoice_amount"  required>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="" style="color: black">C/C Processing Fee($):</label>
                                <input type="text"  class="form-control" id="stripe_fee" value="" name="stripe_fee" readonly required>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="" style="color: black">Stripe Fee charge:</label>
                                <input type="number" min="0" max="3" step="any"  class="form-control" id="stripe_fee_charge" value="3" name="stripe_fee_charge" disabled required>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="" style="color: black">Total Amount($):</label>
                                <input type="number" min="0" step="any"  class="form-control" id="total_amount" value="0" name="total_amount" readonly required>
                            </div>

                        </div>
{{--                        @dd($invoice->estimate_detail)--}}
                        <div class="form-row col-md-12">
                            <div class="form-group col-md-4">
                                <label for="" style="color: black" >Description:</label>
                                <textarea class="form-control" name="description" readonly>@if(@$invoice) {{$invoice->customer->company_name}} @endif</textarea>
                            </div>
                            <div class="form-group col-md-4">
                                @if(@$detail)
{{--                                    @dd($detail);--}}
                                    @else
                                @php
                                    $text= "Inv# " . $invoice->inv_ref . "\r\n";;
                                     foreach($invoice->estimate_detail as $key=>$detail2){

                                            $text=$text."".$detail2->heading."\r\n";
                                    }

//                                     dd($text);
                                @endphp
                                @endif
                                <label for="" style="color: black">Detail:</label>
                                <textarea class="form-control" name="detail" required>@if(@$detail){{$detail}}@else{{$text}}@endif</textarea>
                            </div>

                            <div class="form-group col-md-4">
                                @if(@$payment_link)
                                    <label for="" style="color: black">Payment Link</label>
                                    <input type="text" class="form-control" id="myInput" value="{{@$payment_link}}" name="payment_link"  readonly >
                                    <button type="button" class="btn btn-info" onclick="myFunction()" id="copy">Copy link</button>
                                @endif
                            </div>

                            {{--                            <div class="form-group  col-md-6"  id="fire" style="bottom: 5px">--}}

                            {{--                                <label class="font-weight-bold col-md-5" >Upload Image:  </label>--}}
                            {{--                                <div class="progress  col-md-6 prog_set" id="">--}}
                            {{--                                    <div class="progress-bar" role="progressbar"--}}
                            {{--                                         aria-valuemin="0" aria-valuemax="100"  id="progress0">--}}
                            {{--                                    </div>--}}
                            {{--                                </div>--}}
                            {{--                                <input id="po_attachment" type="file" onclick="fget(this, ok)" class="form-control" accept="image/jpeg,image/jpg"  name="">--}}
                            {{--                                <input type="hidden" name="img" id="upic0" class="upic">--}}
                            {{--                            </div>--}}
                        </div>
                        <div class="form-row col-md-12">


                        </div>



                        <div class="form-row col-md-12">
                            <div class="form-group">
                                    <input type="hidden" class="" id="" value="{{@$invoice->id}}" name="invoice_id">
                                <center>
                                    <input type="submit" class=" btn btn-warning" id="save" value="Create" >
                                </center>
                            </div>



                            {{--                            <p>--}}
                            {{--                                {{@$p3}}--}}
                            {{--                            </p>--}}

                        </div>

                        <table class="table ">
                            <thead>
                                <tr>
                                    <th>Invoice No</th>
                                    <th>Invoice Amount</th>
                                    <th>Stripe Fee</th>
                                    <th>Stripe Fee Charge</th>
                                    <th>Total Amount</th>
                                    <th>Payment Link</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($data as $dt)
                               <tr>
                                   <td>{{$dt->inv_id}}</td>
                                   <td>{{$dt->invoice_amount}}</td>
                                   <td>3%</td>
                                   <td>{{$dt->stripe_charged_fee}}</td>
                                   <td>{{$dt->total_amount}}</td>
                                   <td>{{$dt->payment_link}}</td>
                               </tr>

                            @endforeach
                            </tbody>

                        </table>





                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')

    <script src="{{asset('firebasejs/eforms/fget.js')}}" > </script>
    <script>
        // $( document ).ready(function() {
        //     $('#copy').onclick(function (){
        //         // Get the text field
        //         var copyText = document.getElementById("myInput");
        //
        //         // Select the text field
        //         copyText.select();
        //         copyText.setSelectionRange(0, 99999); // For mobile devices
        //
        //         // Copy the text inside the text field
        //         navigator.clipboard.writeText(copyText.value);
        //
        //         // Alert the copied text
        //         alert("Copied the text: " + copyText.value);
        //     })
        // });

        function myFunction() {
            // Get the text field
            var copyText = document.getElementById("myInput");

            // Select the text field
            copyText.select();
            copyText.setSelectionRange(0, 99999); // For mobile devices

            // Copy the text inside the text field
            navigator.clipboard.writeText(copyText.value);

            // Alert the copied text
            //  alert("Copied the text: " + copyText.value);
            toastr.success('Copied to clip board')
        }



        $(document).ready(function(){



            let invoice_amount=$('#invoice_amount').val();
            invoice_amount=Number(invoice_amount);

            let stripe_fee_amount=((invoice_amount+0.30)/0.971);
            stripe_fee=stripe_fee_amount-invoice_amount
            stripe_fee=stripe_fee.toFixed(2)
            $('#stripe_fee').val(stripe_fee);
            // stripe_fee=Number(stripe_fee);

            function calculate_total(){
                let stripe_fee_charge=$('#stripe_fee_charge').val();
                stripe_fee_charge=Number(stripe_fee_charge);
                let stripe_fee_percent=stripe_fee_charge*(100/3);
                let stripe_fee_apply=stripe_fee*(stripe_fee_percent/100);
                let total_amount=invoice_amount+stripe_fee_apply
                $('#total_amount').val(total_amount);

                console.log(total_amount)
            }
            calculate_total();


            $('#stripe_fee_charge').on('change, keyup',function (){
                let stripe_fee_charge=$('#stripe_fee_charge').val();
                stripe_fee_charge=Number(stripe_fee_charge);
                if(stripe_fee_charge>3||stripe_fee_charge<0){
                    $('#stripe_fee_charge').val('3');
                }


                calculate_total();
            })






        });

$(document).on('keyup','#invoice_amount',function (e){

    let invoice_amount=$('#invoice_amount').val();
    invoice_amount=Number(invoice_amount);

    let stripe_fee_amount=((invoice_amount+0.30)/0.971);
    stripe_fee=stripe_fee_amount-invoice_amount
    stripe_fee=stripe_fee.toFixed(2)
    $('#stripe_fee').val(stripe_fee);
    // stripe_fee=Number(stripe_fee);

    function calculate_total(){
        let stripe_fee_charge=$('#stripe_fee_charge').val();
        stripe_fee_charge=Number(stripe_fee_charge);
        let stripe_fee_percent=stripe_fee_charge*(100/3);
        let stripe_fee_apply=stripe_fee*(stripe_fee_percent/100);
        let total_amount=invoice_amount+stripe_fee_apply
        $('#total_amount').val(total_amount);

        console.log(total_amount)
    }
    calculate_total();


    $('#stripe_fee_charge').on('change, keyup',function (){
        let stripe_fee_charge=$('#stripe_fee_charge').val();
        stripe_fee_charge=Number(stripe_fee_charge);
        if(stripe_fee_charge>3||stripe_fee_charge<0){
            $('#stripe_fee_charge').val('3');
        }


        calculate_total();
    })

});



    </script>


@stop
