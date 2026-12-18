<div class="card-body" style="margin-top: 44px">
    <div class="row">
        <div class="col-md-12">
            <h4>    Estimate Invoice Detail</h4>

            <table class="table table-bordered" >
                <thead>
                <tr>
                    <th>#</th>
                    <th>Invoice Number</th>
                    <th>Detail</th>
                    <th>Date</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody id="acc_table">
                @foreach($dt->estimate_invoices as $keydetailestimate=>$singleestimate)
                    <tr>
                        <td><p style="font-weight: bold">{{$keydetailestimate+1}}</p></td>
                        <td><p style="font-weight: bold">{{$singleestimate->inv_ref}}</p></td>
                        <td>
                            @foreach($singleestimate->estimate_detail as $key=>$detail)
                                @if($key < 2)
                                    {{($detail->heading)}}
                                @endif
                            @endforeach
                            @if(count($singleestimate->estimate_detail) > 1)
                                etc...
                            @endif
                        </td>
                        <td> {{date('m-d-Y', strtotime(@$singleestimate->date))}}</td>
                        <td>$ {{number_format(@$singleestimate->total,2)}}</td>
                        <td>
                            @if($singleestimate->status == 1)
                                <span class="font-weight-bold" style="color: #dc3545;"><strong style="font-weight: bolder"><center>{{ 'Cancelled' }}</center></strong></span>
                            @elseif($singleestimate->status == 2)
                                <span class="font-weight-bold" style="color: #17a2b8;"><strong style="font-weight: bolder"><center>{{ 'Approved' }}</center></strong></span>
                            @endif
                        </td>
                        <td class="no-sort no-click text-right" id="bread-actions">

                            <div class="dropdown open">
                                <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="true">Actions
                                    <span class="caret"></span></button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a href="/admin/view_order/{{$singleestimate->id}}" style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                                            <i class="voyager-eye"></i> <span>View Order</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="/admin/us-estimate-invoice/{{$singleestimate->id}}" style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                            <i class="voyager-eye"></i> <span>View Invoice</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="/admin/us-estimate-invoice/{{$singleestimate->id}}/download_pdf" style="text-decoration: none;padding: 5px 2px 5px 3px;    color: white;background: #f96868;font-size: 12px;">
                                            <i class="voyager-eye"></i> <span>Download Pdf</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    ]

</div>
