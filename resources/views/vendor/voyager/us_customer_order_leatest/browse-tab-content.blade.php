
<div id="" class="tab-pane fade in @if(Auth::user()->hasRole('dieline')) active @endif ">
    <div class="table-responsive">
        <table id="" class="table table-hover table-responsive querytable" style="width: 100% !important;">
            <thead>
            <tr>
                <th>
                    Rep Name
                </th>

                <th>
                    Project No
                </th>

                <th style="min-width: 140px !important;">
                    Query No
                </th>
                <th>
                    Company
                </th>
                <th style="min-width: 150px !important;">
                    Job Name
                </th>
                @if(\Illuminate\Support\Facades\Auth::user()->show_query_dimensions)
                    <th style="min-width: 180px">Dimensions</th>
                @endif
                <th>
                    Date
                </th>
                <th style="min-width: 100px !important;">
                    Status
                </th>
                <th style="white-space: nowrap;">
                    Type
                </th>
                @if(is_dev())
                    <th>
                        Project
                    </th>
                @endif
                <th>
                    Tag
                </th>
                <th>
                    Change Status
                </th>
                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
            </tr>
            </thead>
            <tbody>

            @php $user = auth()->user(); $__user_id = auth()->user()->id;
                $permissionTableName = "us_customer_order_latests";

                $permissions = ["adddieline","viewplans","approveplanimages","calculateweight","calculateprice","viewquote","returntorep","returntodieline","requestpricerevision","cadreverse","requstforcancel","viewcad","edit","createestimate","addtag"];
                $permissionAccess = $roleAccess = [];
                foreach ($permissions as $permission) {
                    $permissionAccess[$permission] = $user->hasPermission($permission."_".$permissionTableName);
                }
                $roles = ["admin","sales","dieline","supervisor","assistant-sales-manager","it_department"];
                foreach ($roles as $role) {
//                    dd($user->hasRole($role),$role);
                    $roleAccess[$role] = $user->hasRole($role);
                }
                $statusTags = [
                    "new" => "primary", //bootstrap primary color
                    "updated" => "success", //bootstrap success color
                    "revision" => "warning", //bootstrap warning color
                ];
            @endphp

            @if(@$queries)
                @foreach($queries as $key1111=>$query)
{{--                    @if($key1111==6)--}}
                        @include('vendor.voyager.us_customer_order_leatest.browse_tab')
{{--                    @else--}}
{{--                    @endif--}}
                @endforeach
            @endif
            </tbody>
        </table>
    </div>
</div>
