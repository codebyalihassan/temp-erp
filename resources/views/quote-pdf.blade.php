
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Print247.us</title>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="icon" href="https://erp.print247.us/images/icon247.png" type="image/gif">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.0/css/bootstrap.min.css">


</head>
<style>
    .container-fluid {
        width: 650px;
        padding-right: 10px;
        padding-left: 10px;
        margin-right: 0px;
        margin-left: 0px;
    }

    .table>tbody>tr>td,
    .table>tbody>tr>th,
    .table>tfoot>tr>td,
    .table>tfoot>tr>th,
    .table>thead>tr>td,
    .table>thead>tr>th {
        padding: 8px;
        line-height: 1.42857143;
        vertical-align: top;
        border-top: none;
    }

    .row>[class*=col-] {
        margin-bottom: 0px !important;
    }

    .table>thead>tr>th {
        /*border-color: #eaeaea;*/
        /*background: #0a568c;*/
        /*background-color:  rgb(10, 86, 140)!important;-webkit-print-color-adjust: exact;*/
        color: black !important;
        color: black;
        font-size: 10px;
        border: none;

    }

    b,
    optgroup,
    strong {
        font-weight: bold;
    }

    hr {
        margin-top: 6px;
        margin-bottom: 0px;
        border: 0;
        border-top: 1px solid #000;
    }

    .maintable td {
        font-size: 14px !important;
        line-height: 1 !important;

    }

    th {
        border-bottom: 1px solid black !important;
        background-color: black;
        color: white;
        padding: 5px;
    }

    tr {
        line-height: 1;
    }

    p {
        font-size: 11px;
    }

    li {
        font-size: 11px;
    }

    td {
        font-size: 11px !important;
    }


    .page-break {
        page-break-before: always;
    }

    .para {
        margin-left: 37px;
        text-align: justify;
        font-size: larger;
        color: #000000;

    }
    body {
        /* font-family: 'opensans', sans-serif !important; */
    }
</style>

<body>
    <div class=" container-fluid" style="margin-top: 10px">
        <div class="page-content read container-fluid quotenew" style="margin-top: 80px;">
            <div>
                <div class="col-md-1 col-sm-1 col-xs-1" style="padding: 5px;margin-top: -25px;">
                    <div style="display: flex; justify-content: space-between; width: 100%">
                        <img src="https://erp.print247.us/images/newlogo.jpeg"
                            style="width: 115px;margin-top: 28px;margin-left: -16px;position: absolute">
                    </div>
                    <div>
                        <h1
                            style="transform: rotate(-90deg);float: left;margin-left: -150px;font-size: 100px;margin-top: 300px;font-style: normal !important;font-family: sans-serif !important;font-weight: bold;margin-right: -50px;">
                            QUOTE</h1>
                    </div>
                    <div style="display: flex; justify-content: space-between; width: 100%">
                        <img src="https://erp.print247.us/images/print247usa.png"
                            style="width: 100px;margin-top: 1000%;margin-left: -85px;position: absolute">
                    </div>
                </div>
                <div class="col-md-10 col-sm-10 col-xs-10" style="padding: 5px;margin-top: -20px;margin-left: -30px">
                    <p  class="para" style="color: black;font-size: 20px;margin-left: 0px; text-align: justify; font-weight: 600;"> Disclaimer:</p>
                    <p class="para" style="color: black;font-size: 13px;margin-left: 0px; text-align: justify; ">
                        We want to emphasize that our estimate is comprehensive, encompassing all essential operations
                        and materials in line with industry standards. If you have any queries, please don't hesitate to
                        reach out. The estimate remains valid for 30 days from the specified date, and pricing
                        adjustments may occur after a final artwork inspection. The countdown for delivery initiation
                        starts upon design file approval and payment receipt. We value your business and eagerly
                        anticipate the opportunity to serve you in the future. Feel free to contact us for any further
                        information or clarification you may need.Any additional tariff, duty, and taxes on goods at the
                        time of arrival, if applicable, shall be paid by the receiver/customer.
                    </p>
                    <table width="100%" style="border-collapse: collapse; margin-bottom: 10px;line-height: 0px">
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Query No:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->query_no ?? 'N/A'}}
                                        {{$request->version}}
                                    </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Customer:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->customer ?? 'N/A'}}
                                    </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Job Name:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->product ?? ''}}
                                    </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">No of Sku's:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->no_of_skus ?? ''}}
                                    </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Turnaround Time:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->turnaround_time ?? ''}}
                                    </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Shipping:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>{{$request->shipping ?? ''}}</p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Stock:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->material ?? 'N/A'}}
                                    </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Finished Size:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>

                                    <p>
                                        {{$request->finished_size ?? 'N/A'}}
                                        2.5 Inch </p>
                                </div>
                            </td>

                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Finishing:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->finishing ?? 'N/A'}}
                                    </p>
                                </div>
                            </td>
                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Extra Finishes:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->extra_finishes ?? 'N/A'}}
                                    </p>
                                </div>
                            </td>
                        </tr>
                        <tr style="line-height: 0px;">
                            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;
                       padding-top: 10px">Representative:</p>
                            </td>
                            <td>
                                <div class="line"
                                    style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                                    <p>
                                        {{$request->representative ?? 'N/A'}}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </table>
                    <table width="100%"
                        style="border-collapse: collapse; margin-bottom: 10px;line-height: 0px;font-size: larger"
                        class="maintable">
                        <tr>
                            <td width="10%" style="padding: 5px 10px; vertical-align: top;">

                            </td>
                            <td width="90%" style="padding: 5px;line-height: 3px;font-weight: 800;color:black">
                                <table class="tables" style="margin-top: 22px;width: 100%" border="1">
                                    <tr>
                                        <td style="padding: 10px; color: black">Tier's:</td>
                                        @for($i = 1; $i <= 3; $i++)
                                        <td class="copy-detail" data-tier="1"
                                            style="padding: 10px; color: black; cursor: pointer">
                                            <p>Tier {{$i}}</p>
                                        </td>
                                        @endfor
                                    </tr>

                                    <tr>
                                        <td style="padding: 10px; color: black">Quantities:</td>
                                        @for($i = 1; $i <= 3; $i++)
                                        <td style="color:black">
                                            {{$request->tiers[$i-1]['quantity'] ?? '0'}}
                                        </td>
                                        @endfor
                                    </tr>


                                    <tr>
                                        <td style="padding: 10px; color: black">Unit Cost :</td>
                                        @for($i = 1; $i <= 3; $i++)
                                        <td style="color:black">
                                            {{$request->tiers[$i-1]['unit_cost'] ?? '0'}}
                                        </td>
                                        @endfor
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px; background: lightgrey; color: black">Estimate Price:
                                        </td>

                                        @for($i = 1; $i <= 3; $i++)
                                        
                                        @php
                                        $quantity = $request->tiers[$i-1]['quantity'] ?? 0;
                                        $unit_cost = $request->tiers[$i-1]['unit_cost'] ?? 0;
                                        @endphp
                                        <td style="background: lightgrey; color:black">
                                            {{$quantity * $unit_cost}}
                                        </td>
                                        @endfor
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                    <table width="100%" style="margin-top: 20px; border-collapse: collapse;">

                        <tr>
                            <td width="10%"></td>
                            <!-- Authorized By -->
                            <td style="width: 40%; text-align: left; vertical-align: top;">
                                <div
                                    style="border-bottom: 2px solid black; display: inline-block; width: 20%; font-family: 'Brush Script MT', cursive; font-size: 18px;">
                                    S M.
                                </div>


                                <p style="margin-top: 5px;">Authorized By</p>
                            </td>

                            <!-- Date -->
                            <td style="width: 30%; text-align: center; vertical-align: top;">
                                <div
                                    style="border-bottom: 2px solid black; display: inline-block; width: 40%; text-align: center;">
                                    {{$request->date ?? date("m-d-Y")}}
                                </div>
                                <p style="margin-top: 5px;">Date</p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
</body>
</html>