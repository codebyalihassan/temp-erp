
        <?php
        $jobName = $item->order_Detail->pluck("project_name")->toArray();
        $jobName = implode(", ", $jobName);
        $jobName = strlen($jobName) > 40 ? substr($jobName, 0, 40) . '...' : $jobName;
        ?>
    <tr>
        <td>
            <center>
                <img class=""
                     src="{{asset('/storage/'.@$item->sale_represent->avatar)}}"
                     height="30px" style="border-radius: 50px;">
            </center>
        </td>
        <td>
            <p style="font-weight: bold">{{$item->order_ref}}</p>
        </td>

        <td>{{$jobName}}</td>
        <td>{{@$item->customer->company_name}}</td>

        <td>{{date('m-d-Y', strtotime($item->date))}}</td>
        <td>
                <?php
                switch ($item->status) {
                    case 0:
                        $status = "Created";
                        $color = "black";
                        break;
                    case 1:
                    case 2:
                    case 3:
                        $status = "Pending Ceo";
                        $color = "orange";
                        break;
                    case 4:
                        $status = "Quote Created";
                        $color = "green";
                        break;
                    case 5:
                        $status = "Estimate";
                        $color = "blue";
                        break;
                    default:
                        $status = "Cancel";
                        $color = "red";
                        break;
                }
                ?>
            <span style="font-weight: bold;color: {{$color}}">{{$status}}</span>

        </td>
        <td class="no-sort no-click text-right" id="bread-actions">
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle"
                        type="button" data-toggle="dropdown">Actions
                    <span class="caret"></span></button>
                <ul class="dropdown-menu">
                    @if($item->status == 0)
                        <li>
                            <a href='{{url("admin/commercial-orders/".$item->id."/edit")}}'
                               style="text-decoration: none;background: #007bff;color:white; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-pen"></i>
                                <span>Edit</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        <a href='{{url("admin/commercial-orders/{$item->id}")}}'
                           style="text-decoration: none;background: #ffc107;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="voyager-eye"></i>
                            <span>View</span>
                        </a>
                    </li>
                        @if(in_array($item->status,[1,2,3]))
                            <li>
                                <a href='{{url("admin/commercial-orders/".$item->id."/calculate-price")}}'
                                   style="text-decoration: none;background: darkorange  ;color:white; font-size: 12px;padding: 5px 7px">
                                    <i class="voyager-pen"></i>
                                    <span>Calculate Price</span>
                                </a>
                            </li>
                        @endif
                        @if(in_array($item->status,[4,5]))
                    <li>
                        <a href='{{url("admin/commercial-orders/{$item->id}/quote")}}'
                           style="text-decoration: none;background: green;color:white; font-size: 12px;padding: 5px 7px">
                            <i class="fa fa-calculator"></i> <span>View Quote</span>
                        </a>
                    </li>
                        @endif
                    @if($item->status == 4)
                        <li>
                            <a href='{{url("admin/commercial-orders/{$item->id}/estimate-invoice")}}'
                               style="text-decoration: none;background: mediumpurple;color:white; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-dollar"></i> <span>Create Estimate Invoice</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </td>
    </tr>
