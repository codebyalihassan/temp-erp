<div class="table-responsive">
    <style>
        /* Combinations table: action dropdown styled like query_account */
        .comb-actions-btn.btn {
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 12px;
            box-shadow: 0 2px 6px rgba(99, 102, 241, 0.25);
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
            border: none !important;
        }
        .comb-actions-btn.btn:hover,
        .comb-actions-btn.btn:focus {
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.30);
            filter: brightness(1.02);
        }
        .comb-actions-menu {
            padding: 8px;
            min-width: 190px;
        }
        .comb-actions-menu > li {
            margin: 6px 0;
        }
        .comb-actions-menu > li > a {
            display: block;
            border-radius: 8px;
            text-decoration: none !important;
            color: #fff !important;
            font-size: 12px;
            padding: 6px 8px;
            border: 1px solid transparent;
        }
        .comb-actions-menu > li > a:hover,
        .comb-actions-menu > li > a:focus {
            text-decoration: none !important;
            filter: brightness(1.03);
        }
        .comb-actions-menu i {
            width: 16px;
            display: inline-block;
            text-align: center;
            margin-right: 6px;
        }
        .comb-actions-menu .divider {
            margin: 10px 0;
        }

        .comb-act-view { background: darkgray; border-color: darkgray; }
        .comb-act-pdf { background: #6c757d; border-color: #6c757d; }
        .comb-act-send { background: #0d6efd; border-color: #0d6efd; }
        .comb-act-edit { background: #10a91d; border-color: #10a91d; }
        .comb-act-del { background: #dc3545; border-color: #dc3545; }

        .comb-act-view:hover, .comb-act-view:focus { background: darkgray !important; }
        .comb-act-pdf:hover, .comb-act-pdf:focus { background: #6c757d !important; }
        .comb-act-send:hover, .comb-act-send:focus { background: #0d6efd !important; }
        .comb-act-edit:hover, .comb-act-edit:focus { background: #10a91d !important; }
        .comb-act-del:hover, .comb-act-del:focus { background: #dc3545 !important; }
    </style>
    <table id="combinationTable" class="table table-hover">
        <thead>
        <tr>
            <th>
                ID
            </th>
            <th>
                Ref No.
            </th>
            <th>
                Date
            </th>
            <th>
                Company Name
            </th>

            <th>
                Order No.
            </th>

            <th>
                Country
            </th>

            <th>
               Status
            </th>

            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
        </tr>
        </thead>
        <tbody>
        @if(count($combinations)>0)
            @foreach($combinations as $combination)
            @php
                $country = @$combination->firstOrder->countryname;
                $orderHasFacility = !empty($combination->firstOrder->facility_id);
            @endphp
                <tr id="myTable">
                    <td>
                        {{$combination->id}}
                    </td>
                    <td>
                        {{$combination->combination_ref}}
                    </td>
                    <td>{{$combination->created_at->format('m-d-Y')}}</td>
                    <td>
                        {{$combination->customer->company_name ?? ''}}
                    </td>
                    <td>
                        {{$combination->view_order_ref}}
                    </td>
                    <td>
                        @if($country)
                        <span><img style="width: 50px;height: 30px;" src="https://erp.print247.us/storage/{{@$country->image}}"></span>
                        @endif
                    </td>

                    <td>
                        @if((int) ($combination->status ?? 0) === 1 && (!empty($combination->colorwing_id) || !empty($combination->production_flow_system_id)))
                            <p style="font-weight: 700;color: green; margin:0;">Approved / Send</p>

                        @elseif((int) ($combination->status ?? 0) === 1)
                            <p style="font-weight: 700;color: green; margin:0;">Approved</p>
                        @elseif((int) ($combination->status ?? 0) === 2)
                            <p style="font-weight: 700;color: red; margin:0;">Rejected</p>
                        @else
                            <p style="font-weight: 700;color: blue; margin:0;">Pending Approval</p>
                        @endif
                    </td>
                    <td class="no-sort no-click text-right" id="bread-actions">
                        <div class="dropdown">
                            <button
                                class="btn btn-primary btn-xs dropdown-toggle comb-actions-btn"
                                type="button"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                            >
                                Actions <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right comb-actions-menu">
                                <li>
                                    <a class="comb-act-view" href='{{url("admin/combinations/{$combination->id}")}}'>
                                        <i class="voyager-eye"></i> View
                                    </a>
                                </li>
                                <li>
                                    <a class="comb-act-pdf" href='{{url("admin/combinations/{$combination->id}/pdf")}}'>
                                        <i class="voyager-file-text"></i> View PDF
                                    </a>
                                </li>

                                @if(checkUserRoles('admin') && $combination->status == 1)
                                    @if(empty($combination->colorwing_id) && @$country->id == 3 && $orderHasFacility)
                                    <li>
                                        <a
                                            href="#"
                                            class="send-colorwing-btn comb-act-send"
                                            data-url='{{ url("admin/combinations/{$combination->id}/send-combination-to-colorwing") }}'
                                        >
                                            <i class="voyager-upload"></i> Send to Color Wing
                                        </a>
                                    </li>
                                    @endif

                                    @if(empty($combination->production_flow_system_id) && @$country->id == 2 && $orderHasFacility)
                                    <li>
                                        <a
                                            href="#"
                                            class="send-colorwing-btn comb-act-send"
                                            data-url='{{ url("admin/combinations/{$combination->id}/send-combination-to-china") }}'
                                        >
                                            <i class="voyager-upload"></i> Send to China
                                        </a>
                                    </li>
                                    @endif
                                @endif

               

                                @if(checkUserRoles('admin','create_combination'))
                                    <li role="separator" class="divider"></li>
                                    @if($combination->status == 0)
                                        <li>
                                            <a class="comb-act-edit" href='{{url("admin/combinations/{$combination->id}/edit")}}'>
                                                <i class="voyager-edit"></i> Edit
                                            </a>
                                        </li>
                                    @endif
                                    @if($combination->status == 0 || @$_REQUEST['delete'] == 3)
                                        <li>
                                            <a
                                                href="#"
                                                class="delete-combination-btn comb-act-del"
                                                data-id="{{ $combination->id }}"
                                            >
                                                <i class="voyager-trash"></i> Delete
                                            </a>
                                        </li>
                                    @endif
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>
            @endforeach
        @endif
        </tbody>
    </table>
</div>

