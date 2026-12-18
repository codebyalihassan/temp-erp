@section('page_header')
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .receipt-image {
            max-width: 100%;
            max-height: 200px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.8);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
        }
    </style>
@endsection
<h1>Receipt Details</h1>

<table>
    <thead>
    <tr>
        <th>Receipt Image</th>
        <th>Creation Date</th>
    </tr>
    </thead>
   <tbody>

   </tbody>
    @foreach($invoices as $invoice)
        <tr>
            <td> <img class="receipt-image" src="{{@$invoice->image}}"  height="50%" width="50%" alt="Receipt Image"></td>
            <td>{{@$invoice->created_at}}</td>
        </tr>
    @endforeach

</table>
