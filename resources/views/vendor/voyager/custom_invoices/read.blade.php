<!DOCTYPE  html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{$invoice->customer->company_name}}</title>
    <style type="text/css"> * {
            margin: 0;
            padding: 0;
            text-indent: 0;
        }

        p {
            color: black;
            font-family: "Times New Roman", serif;
            font-style: normal;
            font-weight: bold;
            text-decoration: none;
            font-size: 20pt;
            margin: 0pt;
        }

        .s1 {
            color: black;
            font-family: "Times New Roman", serif;
            font-style: normal;
            font-weight: bold;
            text-decoration: none;
            font-size: 9pt;
            vertical-align: 1pt;
        }

        .s2 {
            color: black;
            font-family: "Times New Roman", serif;
            font-style: normal;
            font-weight: bold;
            text-decoration: none;
            font-size: 9pt;
        }

        .s3 {
            color: black;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
        }

        .s4 {
            color: black;
            font-family: "Times New Roman", serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 9pt;
            vertical-align: -5pt;
        }

        .s5 {
            color: black;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 12pt;
            vertical-align: -2pt;
        }

        .s6 {
            color: black;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: bold;
            text-decoration: none;
            font-size: 8pt;
        }

        .s7 {
            color: black;
            font-family: Arial, sans-serif;
            font-style: normal;
            font-weight: normal;
            text-decoration: none;
            font-size: 8pt;
        }

        h1 {
            color: black;
            font-family: "Times New Roman", serif;
            font-style: normal;
            font-weight: bold;
            text-decoration: none;
            font-size: 9pt;
        }

        table, tbody {
            vertical-align: top;
            overflow: visible;
        }
    </style>
</head>
<body>

<h1>
    <center>Invoice</center>
</h1>
<div style="display: flex">
    <table style="border-collapse:collapse" cellspacing="0">
        <tr style="height:13pt">
            <td style="width:277pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">FROM</p></td>
        </tr>
        <tr style="height:154pt">
            <td style="width:277pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">Tax ID/EIN/VAT No.: <span>
                <table border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td><img width="227" height="17"
                                 src="data:image/jpg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsLEBYQERMUFRUVDA8XGBYUGBIUFRT/2wBDAQMEBAUEBQkFBQkUDQsNFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBT/wAARCAARAOMDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD9UqBR0oFAAKKKKACijNFABRRRQAUHpRiigAooooAKM0UUAFFFFABR1oNFAAKKKKADFFFFABRQaKAEpaKBQAUUUUALRSYooAQ9KKKKAE9KWiigAHehqKKAA9KUf1oooAQdaD3oooAXvR6fWiigA70DpRRQACk7UUUAL3o7miigAPSgdKKKAA9qO9FFACHvQe1FFAAOhoNFFAC9qQ96KKAENFFFAH//2QAA"/>
                        </td>
                    </tr>
                </table>
                </span></p><p style="text-indent: 0pt;text-align: left;"><br/></p>
{{--                @dd($invoice->company_detail);--}}
                <p class="s2"
                   style="padding-left: 2pt;padding-right: 60pt;text-indent: 0pt;line-height: 130%;text-align: left;">
                    Contact Name: <span class="s3">{{$invoice->company_detail->name}}</span><br>
                    <span class="s3"> {{$invoice->company_detail->company_name}}</span></p>
                <p class="s3"
                   style="padding-left: 2pt;padding-right: 92pt;text-indent: 0pt;line-height: 131%;text-align: left;">
                    {{$invoice->company_detail->address}}</p>
                <p class="s3"
                   style="padding-left: 2pt;padding-right: 120pt;text-indent: 0pt;line-height: 131%;text-align: left;">
                    {{$invoice->company_detail->street}}, {{$invoice->company_detail->city}}, {{$invoice->company_detail->state}}</p>
                    </p>
                <p style="text-indent: 0pt;text-align: left;"></p>
                <p class="s3" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">{{$invoice->company_detail->country}}</p>
                <p class="s3" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Phone:{{$invoice->company_detail->phone_no}}</p>
                <p class="s3" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Email:{{$invoice->company_detail->email}}</p>
            </td>
        </tr>
        <tr style="height:17pt">
            <td style="width:277pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2" style="padding-top: 4pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">SHIP TO</p>
            </td>
        </tr>
        <tr style="height:85pt">
            <td style="width:277pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2"
                   style="padding-top: 1pt;padding-left: 2pt;padding-right: 35pt;text-indent: 0pt;text-align: left;">Tax
                    ID/VAT No.: <span><br>

                </span><span class="s4"> </span> Name: <span class="s3">{{$invoice->customer->company_name}}</span>
                <p class="s3" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;"> {{$invoice->customer->address}}</p>
                <p class="s3" style="padding-left: 2pt;text-indent: 0pt;text-align: left;"> {{$invoice->customer->city}} {{$invoice->customer->state}} {{$invoice->customer->zipcode}}</p>
                <p class="s3" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">United States</p>
{{--                <p class="s2" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Phone: <span--}}
{{--                        class="s3"> {{@$invoice->customer->phone_no ?? @$invoice->customer->customer->phone_no}}</span></p>--}}
            <p class="s2" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Phone: <span
                        class="s3"> (346) 246-1639</span></p>
            </td>
        </tr>
    </table>
    <table style="border-collapse:collapse" cellspacing="0">
        <tr style="height:13pt">
            <td style="width:279pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">.</p></td>
        </tr>
        <tr style="height:154pt">
            <td style="width:279pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2" style="padding-left: 2pt;text-indent: 0pt;line-height: 13pt;text-align: left;">Waybill
                    Number:
                    <span class="s3" style="text-transform: uppercase">{{$invoice->shipment_id}}</span><span class="s5">/{{$invoice->tracking_number}}</span></p>
                <p class="s2" style="padding-left: 2pt;text-indent: 0pt;text-align: left;text-transform: uppercase">Shipment ID: <span
                        class="s3">{{$invoice->shipment_id}}</span>
                </p>
                <p style="text-indent: 0pt;text-align: left;"><br/></p>
                <p style="padding-left: 21pt;text-indent: 0pt;text-align: left;"><span>
                <table border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td><img width="246" height="42"
                                 src="data:image/jpg;base64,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"/>
                        </td>
                    </tr>
                </table>
                </span></p><p style="text-indent: 0pt;text-align: left;"><br/></p>
                <p class="s6" style="padding-left: 8pt;text-indent: 0pt;line-height: 9pt;text-align: left;">Date: <span
                        class="s7">{{date('d/M/Y', strtotime($invoice->date))}}</span></p>
                <p class="s6" style="padding-left: 8pt;text-indent: 0pt;line-height: 9pt;text-align: left;">Invoice
                    No: {{$invoice->id}}</p>
                <p class="s6" style="padding-left: 8pt;text-indent: 0pt;line-height: 9pt;text-align: left;">PO No: <span
                        class="s7">{{rand(1000000000, 9999999999)}}</span></p>
                <p class="s6" style="padding-left: 8pt;text-indent: 0pt;line-height: 9pt;text-align: left;">Terms of Sale (Incoterm):
                    <span class="s7">Ex Factory</span></p>
                <p class="s6" style="padding-left: 8pt;text-indent: 0pt;line-height: 9pt;text-align: left;">Reason for SALE: <span
                        class="s7">Commercial</span></p>
                <p class="s6" style="padding-left: 8pt;text-indent: 0pt;line-height: 9pt;text-align: left;">Origin: <span
                        class="s7">China</span></p>
            </td>
        </tr>
        <tr style="height:17pt">
            <td style="width:279pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">SOLD TO
                    INFORMATION</p></td>
        </tr>
        <tr style="height:85pt">
            <td style="width:279pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
                <p class="s2"
                   style="padding-top: 1pt;padding-left: 2pt;padding-right: 179pt;text-indent: 0pt;line-height: 131%;text-align: left;">
                    Tax ID/VAT No.: <br> Name: <span class="s3">Print247 </span></p>
                @php
                    $company=\App\CompanyDetail::find(1);
                @endphp
                <p class="s3" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">10816 Fallstone Rd #500</p>
                <p class="s3" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">Houston TX 77099</p>
                <p class="s3" style="padding-left: 2pt;text-indent: 0pt;text-align: left;">United States</p>
                <p class="s2" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Phone: <span
                        class="s3"> (346) 246-1639</span></p>
{{--                <p class="s2" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Phone: <span--}}
{{--                        class="s3"> {{$company->direct}}</span></p>--}}
{{--            <p class="s2" style="padding-top: 3pt;padding-left: 2pt;text-indent: 0pt;text-align: left;">Phone: <span--}}
{{--                        class="s3">(469) 990-9878</span></p></td>--}}
        </tr>
    </table>
</div>

<p style="padding-left: 5pt;text-indent: 0pt;text-align: left;"><span
        style=" color: black; font-family:&quot;Times New Roman&quot;, serif; font-style: normal; font-weight: normal; text-decoration: none; font-size: 10pt;"> </span>
</p>
<p style="text-indent: 0pt;text-align: left;"><br/></p>
<table style="border-collapse:collapse;width: 100%" cellspacing="0">
    <tr style="height:17pt">
        <td style="width:82pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-right: 6pt;text-indent: 0pt;text-align: right;">Units U/M</p>
        </td>
        <td style="width:140pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-left: 5pt;text-indent: 0pt;text-align: left;">Description of
                Goods/Part No.</p></td>
        <td style="width:76pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-left: 9pt;text-indent: 0pt;text-align: left;">Harm. Code</p>
        </td>
        <td style="width:79pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-left: 20pt;text-indent: 0pt;text-align: left;">C/T/O</p></td>
        <td style="width:104pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-right: 29pt;text-indent: 0pt;text-align: right;">Unit
                Value</p></td>
        <td style="width:79pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">Total
                Value</p></td>
    </tr>
{{--    @dd($invoice->details);--}}
    @foreach($invoice->details as $key1=>$dt)
    <tr style="height:33pt">
        <td style="width:82pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s3" style="padding-top: 2pt;padding-right: 5pt;text-indent: 0pt;text-align: right;">{{$dt->units}} PCS</p>
        </td>
        <td style="width:140pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s3" style="padding-top: 2pt;padding-left: 6pt;text-indent: 0pt;text-align: left;">{{$dt->commodity->name}}</p></td>
        <td style="width:76pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s3" style="padding-top: 2pt;padding-left: 8pt;text-indent: 0pt;text-align: left;">{{$dt->commodity->code}}</p>
        </td>
        <td style="width:79pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s3" style="padding-top: 2pt;padding-left: 20pt;text-indent: 0pt;text-align: left;">CN</p></td>
        <td style="width:104pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s3" style="padding-top: 2pt;padding-right: 29pt;text-indent: 0pt;text-align: right;">{{$dt->amount}}</p></td>
        <td style="width:79pt;border-top-style:solid;border-top-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
            <p class="s3" style="padding-top: 2pt;text-indent: 0pt;text-align: right;">{{$dt->line_total}}</p></td>
    </tr>
    @endforeach
</table>
<p style="text-indent: 0pt;text-align: left;"><br/></p>
<p style="text-indent: 0pt;text-align: left;"><br/></p>
<p style="padding-left: 6pt;text-indent: 0pt;line-height: 1pt;text-align: left;"/>
<h1 style="padding-left: 9pt;text-indent: 0pt;line-height: 10pt;text-align: left;">Additional Comments:</h1>
<p style="text-indent: 0pt;text-align: left;"><br/></p>
<div style="display: flex">
    <table style="border-collapse:collapse;" cellspacing="0">
        <tr style="height:17pt">
            <td style="width:193pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt">
<h1 style="text-indent: 0pt;line-height: 10pt;text-align: left;padding: 5px">Declaration Statement:</h1>

            </td>

        </tr>
        <tr style="border-left: 1px solid black"> </tr>
        <tr style="border-left: 1px solid black"> </tr>
        <tr style="border-left: 1px solid black"> </tr>
        <tr style="height:34pt">
            <td style="width:280pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt"
                colspan="2">
                <div style="display: flex">
                <h1 style="text-indent: 0pt;line-height: 10pt;text-align: left;">Shipper:</h1>
                <h1 style="text-indent: 0pt;line-height: 10pt;text-align: left;margin-left: 42%">Date:</h1>
                </div>
            </td>
        </tr>



    </table>

<table style="border-collapse:collapse;" cellspacing="0">
    <tr style="height:17pt">
        <td style="width:193pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt">
            <p class="s2" style="padding-top: 4pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">Invoice Line
                Total:</p></td>
        <td style="width:87pt;border-top-style:solid;border-top-width:1pt;border-right-style:solid;border-right-width:1pt">
            <p class="s3" style="padding-top: 4pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">{{$invoice->details->sum('line_total')}}</p>
        </td>
    </tr>
    <tr style="height:14pt">
        <td style="width:193pt;border-left-style:solid;border-left-width:1pt"><p class="s2"
                                                                                 style="padding-top: 1pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">
                Discount/Rebate:</p></td>
        <td style="width:87pt;border-right-style:solid;border-right-width:1pt"><p class="s3"
                                                                                  style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">
                0.00</p></td>
    </tr>
    <tr style="height:14pt">
        <td style="width:193pt;border-left-style:solid;border-left-width:1pt"><p class="s2"
                                                                                 style="padding-top: 1pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">
                Invoice Sub-Total:</p></td>
        <td style="width:87pt;border-right-style:solid;border-right-width:1pt"><p class="s3"
                                                                                  style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">
                {{$invoice->details->sum('line_total')}}</p></td>
    </tr>
    <tr style="height:14pt">
        <td style="width:193pt;border-left-style:solid;border-left-width:1pt"><p class="s2"
                                                                                 style="padding-top: 1pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">
                Freight:</p></td>
        <td style="width:87pt;border-right-style:solid;border-right-width:1pt"><p class="s3"
                                                                                  style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">
                0.00</p></td>
    </tr>
    <tr style="height:14pt">
        <td style="width:193pt;border-left-style:solid;border-left-width:1pt"><p class="s2"
                                                                                 style="padding-top: 1pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">
                Insurance:</p></td>
        <td style="width:87pt;border-right-style:solid;border-right-width:1pt"><p class="s3"
                                                                                  style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">
                0.00</p></td>
    </tr>
    <tr style="height:14pt">
        <td style="width:193pt;border-left-style:solid;border-left-width:1pt"><p class="s2"
                                                                                 style="padding-top: 1pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">
                Other (Other):</p></td>
        <td style="width:87pt;border-right-style:solid;border-right-width:1pt"><p class="s3"
                                                                                  style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">
                0.00</p></td>
    </tr>
    <tr style="height:14pt">
        <td style="width:193pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt">
            <p class="s2" style="padding-top: 1pt;padding-right: 48pt;text-indent: 0pt;text-align: right;">Total Invoice
                Amount:</p></td>
        <td style="width:87pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt">
            <p class="s3" style="padding-top: 1pt;padding-right: 4pt;text-indent: 0pt;text-align: right;">{{$invoice->details->sum('line_total')}}</p>
        </td>
    </tr>
    <tr style="height:34pt">
        <td style="width:280pt;border-top-style:solid;border-top-width:1pt;border-left-style:solid;border-left-width:1pt;border-bottom-style:solid;border-bottom-width:1pt;border-right-style:solid;border-right-width:1pt"
            colspan="2"><p class="s2"
                           style="padding-top: 4pt;padding-left: 43pt;padding-right: 25pt;text-indent: 0pt;text-align: center;">
                Total Number of Packages: <span class="s3"> {{$invoice->total_pakages}}   </span>Currency: <span class="s3">USD</span></p>
            <p class="s2"
               style="padding-top: 3pt;padding-left: 31pt;padding-right: 25pt;text-indent: 0pt;text-align: center;">
                Total Weight: <span class="s3">{{$invoice->total_weight}} KGS</span></p></td>
    </tr>
</table>
</div>
<p style="padding-left: 6pt;text-indent: 0pt;text-align: left;"><span
        style=" color: black; font-family:&quot;Times New Roman&quot;, serif; font-style: normal; font-weight: normal; text-decoration: none; font-size: 10pt;"> </span>
</p></body>
</html>
<script>
    window.onload = function() {
        window.print();
    }
</script>
{{--@dd($invoice->details,$invoice);--}}
