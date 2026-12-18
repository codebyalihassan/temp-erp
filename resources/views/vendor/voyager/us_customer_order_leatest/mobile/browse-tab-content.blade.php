<div id="" class="tab-pane fade in @if(Auth::user()->hasRole('dieline')) active @endif " style="margin-top: -35px !important;">
    <div class="table-responsive" style="overflow-x: hidden">
        <table id="" class="table table-hover table-responsive querytable" style="width: 100% !important;">
            <thead>
            <tr>
                <th>
                </th>
            </tr>
            </thead>
            <tbody>
            @if(@$queries)
                @foreach($queries as $query)
                    @include('vendor.voyager.us_customer_order_leatest.mobile.browse_tab')
                @endforeach
            @endif
            </tbody>
        </table>
    </div>
</div>
