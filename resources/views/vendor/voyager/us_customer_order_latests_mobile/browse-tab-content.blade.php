<div class="tab-pane fade in active" style="margin-top: 0 !important;">
    <div class="table-responsive rfq-table-wrap">
        <table class="table table-hover querytable" style="width: 100% !important;">
            <thead>
            <tr>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @if(@$queries)
                @foreach($queries as $query)
                    @include('vendor.voyager.us_customer_order_latests_mobile.browse_tab')
                @endforeach
            @endif
            </tbody>
        </table>
    </div>
</div>
