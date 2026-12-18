
                   <table role="table" class="table-hover table-nowrap align-middle mb-0 table example" id="example">
                       <thead>
                       <tr role="row">
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Sale Rep</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Order No</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Invoice No</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Job Name</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Customer Name</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Type</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Time</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">STATUS</th>
                           <th class="sort " title="Toggle SortBy" style="cursor: pointer;">Logs</th>
                           <th class=" " title="Toggle SortBy" style="cursor: pointer;">Action</th>
                       </tr>
                       </thead>
                       <tbody role="rowgroup" >
                       @foreach($order as $keycheck=>$order_taking)
                           {{--                                    @dd($order_taking->sale_represent)--}}
                           <tr>
                               <td><center>
                                       <img class="" src="https://erp.print247.us/storage/{{@$order_taking->sale_represent->users->avatar}}" height="50px" style="border-radius: 50px">
                                       <p style="display: none">{{@$order_taking->sale_represent->representative_name}}</p>
                                   </center></td>
                               <td>
                                   <p style="font-weight: bold">{{sprintf('%04d',@$order_taking->ref_order_id)}}{{'-'}}{{date('Y-m', strtotime(@$order_taking->job_date))}}</p>
                               </td>
                               <td>
                                       <?php
                                       $inv_ref = @$order_taking->inv_detail->invoice_main->inv_ref;
                                       $arr = explode('-', $inv_ref);
                                       $invoice_id = $arr[0];
                                       ?>
                                   @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('invoice-report') || Auth::user()->hasRole('logistic') )
                                       <a target="_blank"
                                          href="{{url('/admin/invoice-reports')."/$invoice_id"}}"
                                          style="font-weight: bold;text-decoration: none">{{$inv_ref}}</a>

                                   @else
                                       <p style="font-weight: bold">{{$inv_ref}}</p>

                                   @endif
                               </td>


                               <td>
                                   {{--                                                @dd($order_taking->order_takingDetail);--}}
                                   @foreach($order_taking->order_takingDetail as $key=>$order_detail)
                                       @if($key < 2)
                                           {{($order_detail->job_name)}}
                                       @endif
                                   @endforeach
                                   @if(count($order_taking->order_takingDetail) > 1)
                                       etc...
                                   @endif

                               </td>
                               <td>{{@$order_taking->customer->company_name}}</td>
                               <td>
                                   @php
                                       $detail=json_decode(@$order_taking->order_takingDetail[0]->invoice_detail->json);
                                   @endphp
                                   @if(@$detail->type == 2)
                                       <span
                                           class="font-weight-bold text-danger">{{'Mylor Bag'}}</span>
                                   @elseif(@$detail->type == 1)
                                       <span
                                           class="font-weight-bold text-success">{{'Folding Carton'}}</span>
                                   @elseif(@$detail->type == 3)
                                       <span class="font-weight-bold text-success">{{'Label'}}</span>
                                   @elseif(@$detail->type == 4)
                                       <span
                                           class="font-weight-bold text-success">{{'Rigid Box'}}</span>
                                   @endif
                               </td>
                               <td role="cell">...</td>
                               <td role="cell">
                                   @if($order_taking->new_status==3)
                                       <span style="color: green;font-weight: 700">Order in Production</span>

                                   @else
                                       @if($order_taking->qc_approve==1)
                                           <span style="color: red;font-weight: 700">Qc Approved</span>
                                       @else
                                           <span style="color: red;font-weight: 700">Qc Pending</span>

                                       @endif
                                   @endif

                                   / <span style="color: darkblue;font-weight: 700">{{$order_taking->production_status}}</span></td>
                               <td style="min-width: 150px">
                                   @if(count($order_taking->logs)>0)
                                       <button class="btn btn-link btn " style="margin-bottom: -10px;float: right;margin-right: 26px;background: #ccc;text-decoration: none" data-toggle="collapse" data-target="#collapse{{$keycheck}}" aria-expanded="true" aria-controls="collapseOne">
                                           View Detail</button>
                                       <div id="collapse{{$keycheck}}" class="collapse " aria-labelledby="heading{{$keycheck}}" data-parent="#accordion" style="margin-top: 59px">
                                           <div class="card-body">
                                               <table class="table-hover table-nowrap align-middle mb-0 table">
                                                   <thead>
                                                   <tr>
                                                       <th class="th_sub">Date</th>
                                                       <th class="th_sub">Status</th>
                                                   </tr>
                                                   </thead>
                                                   <tbody>

                                                   @foreach($order_taking->logs as $single_logs)
                                                       <tr style="font-size: 10px">
                                                           <th class="th_sub">{{ date('m-d-Y', strtotime(@$single_logs->created_at)) }}</th>
                                                           <th class="th_sub">{{ @$single_logs->status}}</th>
                                                       </tr>
                                                   @endforeach
                                                   </tbody>
                                               </table>
                                           </div>

                                       </div>
                                   @endif
                               </td>

                               <td role="cell">
                                   <input type="text"  class="changestatus">
                                   <input type="hidden" value="{{$order_taking->id}}"  class="changeid">
                               </td>
                           </tr>

                       @endforeach
                       </tbody>
                   </table>

<script>
    $('.example').DataTable({
        "order": false,
        "pageLength": 25,
        dom: 'Bfrtip',
        buttons: [
            'copy','pdf',{

                extend: 'excel',


                exportOptions: {
                    columns: [ 0, 1, 2, 3,4,5 ,6,7]

                },
                customize: function( xlsx ) {
                    var sheet = xlsx.xl.worksheets['sheet1.xml'];

                    $('row B[r^="B"]', sheet).attr( 's', '2' );
                }
            },{

                extend: 'print',


                exportOptions: {
                    columns: [ 0, 1, 2, 3,4,5 ,6,7]

                }
            }
        ],

//                "order": [[ 3, "desc" ]]
    });
</script>
