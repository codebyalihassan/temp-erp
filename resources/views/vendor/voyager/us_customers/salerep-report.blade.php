<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Information</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }

        tr {
            /* Adjust the width of the table row */
            width: 50px; /* Example width */
        }

        th, td {
            border: 1px solid #dddddd;
            padding: 8px;
            text-align: left;
            /* Adjust the width of the table data */
            width: 30px; /* Example width */
        }

        th {
            background-color: #f2f2f2;
        }

        .page-break {
            page-break-before: always; /* or page-break-after: always; */
        }

    </style>
</head>
<body>
<table>
    @foreach($customers as $customer)

        @if(isset($customer[0]->representative_name))
            <th colspan="7" style="font-size: 25px">{{@$customer[0]->representative_name->name}}</th>
        @else
            <th colspan="7" style="font-size: 25px">Free Agents</th>
        @endif

        <thead>
        <tr>
            <th>Sr</th>
            <th>Customer Name</th>
            <th>Company Name</th>
            <th>Sales Rep Name</th>
            <th>Last Invoice Date</th>
            <th>Last Invoice Amount</th>
            <th>Current Year Invoices Amount</th>
        </tr>
        </thead>
        <tbody>
        @foreach($customer as $key =>$cus)
            <tr>
                <td>{{$key+1}}</td>
                <td>{{@$cus->name}}</td>
                <td>{{@$cus->company_name}}</td>
                @if(isset($cus->representative_name))
                    <td>{{@$cus->representative_name->name}}</td>
                @else
                    <td>Not Assigned Yet</td>
                @endif
                <td>{{ @$cus->lastInvoice ? date("m-d-Y",strtotime($cus->lastInvoice->date)) : ""}}</td>
                <td>{{@$cus->lastInvoice ? number_format($cus->lastInvoice->customer_payment_status_detail_sum_amount) : ""}}</td>
                <td>{{number_format(@$cus->currentYearInvoices->sum("customer_payment_status_detail_sum_amount"))}}</td>
            </tr>
        @endforeach


        </tbody>
        @if($loop->remaining!=0)
            <div class="page-break"></div>
        @endif
    @endforeach
</table>
</body>
</html>
