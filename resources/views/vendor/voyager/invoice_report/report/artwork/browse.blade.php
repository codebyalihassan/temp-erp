<div class="panel panel-bordered">
    <div class="panel-body">
        <a href="" class="not-redirect"><h3>Artwork</h3></a>
        <div class="row" style="display:flex; justify-content: start">
            <div class="col-md-6">
                @php
                    switch($pdf->status){
                        case 0:
                            $status = 'Pending';
                            break;
                        case 1:
                            $status = 'Approved';
                            break;
                        case 3:
                            $status = 'Revision';
                            break;
                        default:
                            $status = 'Pending';
                    }
                @endphp
                <div style="padding: 10px;display: flex;">
                    <table class="detail-table" style="width:100%">
                        <tr>
                            <th>Status:</th>
                            <th>
                                {{$status}}
                            </th>
                        </tr>
                        <tr>
                            <th>Customer Name:</th>
                            <th>
                                {{@$pdf->customer->company_name}}
                            </th>
                        </tr>
                        <tr>
                            <th>SalesPerson:</th>
                            <th>
                                {{@$pdf->sale->name}}
                            </th>
                        </tr>
                        <tr>
                            <th>Job Name:</th>
                            <th>
                                {{$pdf->name}}
                            </th>
                        </tr>
                        <tr>
                            <th>Designer:</th>
                            <th>
                                {{@$pdf->designer->name}}
                            </th>
                        </tr>
                        <tr>
                            <th>Design:</th>
                            <th>
                                {{$pdf->design_type=="Design" ? 'Artwork' : $pdf->design_type}}
                            </th>
                        </tr>
                        <tr>
                            <th>Approve Time:</th>
                            <th>
                                {{@$pdf->calculate_approve_time}}
                            </th>
                        </tr>
                    </table>
                </div>

            </div>
        </div>
        <div style="width: 100%" href="100vh">
            <object data="{{$pdf->file}}"
                    type="application/pdf" width="100%" height="500px">
                <p>Unable to display PDF file. <a
                        href="{{$pdf->file}}">Download</a>
                    instead.</p>
            </object>
        </div>
        @include('vendor.voyager.invoice_report.report.activity')
    </div>
</div>
