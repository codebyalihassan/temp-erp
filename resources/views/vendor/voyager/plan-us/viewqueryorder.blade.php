<div class="card-body" style="margin-top: 44px">

    <div class="row">
        <div class="col-md-12">
            <h4>Query Order</h4>

            <table class="table table-bordered" >
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Job Name</th>
                    <th>T1</th>
                    <th>T2</th>
                    <th>T3</th>

                </tr>
                </thead>
                <tbody id="acc_table">
                  @foreach($dt->order_Detail as $singledetail)
                      <tr>
                          <td>{{$singledetail->id}}</td>
                          <td>{{$singledetail->job_name}}</td>
                          <td><a class="btn btn-success" style="text-decoration:none" href="https://erp.print247.us/admin/us-customer-order-latests/{{$dt->id}}?pdf=3&detailid={{$singledetail->id}}&selecttier=1">Est Order</a></td>
                          <td><a class="btn btn-success" style="text-decoration:none"  href="https://erp.print247.us/admin/us-customer-order-latests/{{$dt->id}}?pdf=3&detailid={{$singledetail->id}}&selecttier=2">Est Order</a></td>
                          <td><a class="btn btn-success" style="text-decoration:none"  href="https://erp.print247.us/admin/us-customer-order-latests/{{$dt->id}}?pdf=3&detailid={{$singledetail->id}}&selecttier=3">Est Order</a></td>
                      </tr>
                  @endforeach
                </tbody>
            </table>
        </div>
    </div>



</div>
