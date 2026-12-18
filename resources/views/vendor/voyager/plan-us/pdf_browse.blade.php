<div class="card-body" style="margin-top: 44px">

    <div class="row">
        <div class="col-md-12">
            <h4>Share & Proof</h4>

            <table class="table table-bordered" >
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Job Name</th>
                    <th>Stock</th>
                    <th>Customer Name</th>
                    <th>Designer Name</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody id="acc_table">
                @if($pdf)
                    @foreach($pdf as $singlepdf)
                        <tr>
                            <td>{{$singlepdf->serial}}</td>
                            <td>{{$singlepdf->name}}</td>
                            <td>{{$singlepdf->stock}}</td>
                            <td>{{$singlepdf->customer->company_name}}</td>
                            <td>{{@$singlepdf->designer->name}}</td>
                            <td>
                                @if($singlepdf->status==0)
                                    <span style="font-weight: bold; font-style: italic;">Pending</span>
                                @elseif($singlepdf->status==1)
                                    <span style="color: green; font-weight: bold; font-style: italic;">Approved</span>
                                @elseif($singlepdf->status==2)
                                    <span style="color: red; font-weight: bold; font-style: italic;">Rejected</span>
                                @elseif($singlepdf->status==4)
                                    <span style="color: red; font-weight: bold; font-style: italic;">Canceled</span>
                                @elseif($singlepdf->status==3)
                                    <span class="tooltips">Revision
                                                                                      @if(strlen(@$singlepdf->last_revision)>0)
                                            <span class="tooltiptext"><span style="color: #38b0f1;"> {{@$singlepdf->last_revision_created}}</span>: {{$singlepdf->last_revision}}</span>
                                        @else
                                            <span class="tooltiptext"><span style="color: #38b0f1;"> {{@$singlepdf->last_revision_created}}</span>: Revesion made without any comments.</span>
                                        @endif
                                                                                         </span>
                                @endif
                            </td>
                            <td></td></tr>

                    @endforeach




                @endif
                </tbody>
            </table>
        </div>
    </div>



</div>
