<tr data-id="{{$us_customer->id}}" data-odoo-id="{{$us_customer->odoo_id}}">
    <td>
        {{$us_customer->id}}
    </td>
    <td>
        {{$us_customer->company_name}}
    </td>
    <td>
        {{$us_customer->name}} {{$us_customer->last_name}}
    </td>
    <td>
        {{@$us_customer->representative_name->name}}
    </td>
    <td>
        {{$us_customer->phone_no}}
    </td>

    <td>
        {{$us_customer->email}}
    </td>
    <td>
        {{str_limit($us_customer->city,30)}}
    </td>
    <td>
        {{$us_customer->state}}
    </td>
    <td>
        {{$us_customer->zipcode}}
    </td>

    @if(checkUserRoles("admin"))
    <td>
        <div>
            <label class="switch" style="margin-right: 20px">
                <input data-id="{{$us_customer->id}}" type="checkbox" @if($us_customer->credit_charge) checked
                       @endif onchange="changeCreditCharge(this)">
                <span class="slider round"></span>
            </label>
        </div>
    </td>
    @endif
    <td>
        @if($us_customer->status_active==1)
            <span style="font-weight: bolder;color: green">Active / @if(date("Y-m",strtotime($us_customer->created_at)) == date("Y-m"))
                    New
                @endif</span>
        @else
            <span style="font-weight: bolder;color: red">DeActivate</span>
        @endif
    </td>

    <td>
        @if(isset($us_customer->dynamicStatus))
            <span
                style="    color: black;font-weight: 600">{{@$us_customer->dynamicStatus->title}}</span>
        @else

        @endif
    </td>
    @if(is_dev())
        <td style="display: flex; gap:5px;align-items: center">
            <input class="odoo_id_input odoo-things" type="number" value="{{$us_customer->odoo_id}}">
            <button type="button" class="btn btn-success btn-sm hide odoo-things" onclick="updateOdooId(this)">Save
            </button>
        </td>
    @endif
    <td>
        {{$us_customer->zoho_ref_id}}
    </td>
    <td class="no-sort no-click text-right" id="bread-actions">
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">
                Actions
                <span class="caret"></span></button>
            <ul class="dropdown-menu">
                @if(checkUserRoles("admin","supervisor","sales"))

                    <li><a href='{{url("admin/us-customers/{$us_customer->id}")}}'
                           style="text-decoration: none;background: #ffc107;color:white; font-size: 12px;padding: 5px 7px"><i
                                class="voyager-eye"></i> <span>View</span></a></li>
                    <li><a href='{{url("admin/us-customers/{$us_customer->id}/edit")}}'
                           style="text-decoration: none;background: blue;color:white; font-size: 12px;padding: 5px 7px"><i
                                class="voyager-plus"></i><span>Add Ship To</span></a></li>
                    @if($user->role->name=='admin')
                        <li><a href='{{url("admin/customer/$us_customer->id/report")}}'
                               style="text-decoration: none;background: blue;color:white; font-size: 12px;padding: 5px 7px">
                                <i class="voyager-plus"></i> <span>Report</span>
                            </a></li>
                    @if($us_customer->odoo_id == null)
                        <li><a data-id='{{$us_customer->id}}' class="sync-in-odoo"
                               style="text-decoration: none;background: #0e989c;color:white; font-size: 12px;padding: 5px 7px"><span>Sync In Odoo</span>
                            </a></li>
                        @endif
                    @endif
                    <li><a href='{{url("admin/us-customers/{$us_customer->id}/customer_edit")}}'
                           style="text-decoration: none;background: blue;color:white; font-size: 12px;padding: 5px 7px"
                           class="btn btn-success">
                            <i class="voyager-edit"></i> <span>Edit</span>
                        </a></li>
                    <li>
                        @endif


                    </li>

            </ul>
        </div>
        @if(checkUserRoles("admin","supervisor","sales"))
            <div class="btn-group pull-right des">
                <button type="button"
                        style="color: white;background: grey;padding: 2px 2px 3px 10px;margin: -1px;"
                        class="btn btn-sm btn-secondary dropdown-toggle "
                        data-toggle="dropdown" aria-haspopup="true"
                        aria-expanded="false">
                    Select Status
                </button>
                <div class="dropdown-menu">
                    @foreach($statuses as $status)
                        @if($user->role->name=='sales')

                            @if(@$status->slug=='inactive')
                                <a data-id="{{$us_customer->id}}"
                                   data-browse="{{@$us_customer->dynamicStatus->slug}}"
                                   data-action="{{@$status->slug}}"
                                   class="updatecustomerstatus"
                                   style="text-decoration: none; font-size: 10px;     display:flex; border-radius: 5px;   color: white; font-weight: 600;cursor: pointer; @if(@$us_customer->dynamic_status==$status->id) background: #2d32cd; @else background: #6e8f8f; @endif   padding: 5px 10px; gap: 5px; margin: 4px 10px; align-items: center;">
                                    <i class="voyager-edit"
                                       style="display: flex;"></i>
                                    <span>{{@$status->title}}</span>
                                </a>
                            @endif
                        @else
                            <a data-id="{{$us_customer->id}}"
                               data-browse="{{@$us_customer->dynamicStatus->slug}}"
                               data-action="{{@$status->slug}}"
                               class="updatecustomerstatus"
                               style="text-decoration: none;  font-size: 10px;     display:flex; border-radius: 5px;   color: white; font-weight: 600;cursor: pointer; @if(@$us_customer->dynamic_status==$status->id) background: #2d32cd; @else background: #6e8f8f; @endif   padding: 5px 10px; gap: 5px; margin: 4px 10px; align-items: center;">
                                <i class="voyager-edit"
                                   style="display: flex"></i>
                                <span>{{@$status->title}}</span>
                            </a>
                        @endif
                    @endforeach


                </div>
            </div>
        @endif
    </td>
</tr>

