<div class="dropdown">
    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu">
        <li>
            <a href='{{ url('admin/customer-orders-view/' . $order->id) }}'
                style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                <span>View Order</span>
            </a>
        </li>
        <li>
            <a href='{{ url('admin/portal-complete-orders/pdf/' . $order->id) }}'
                style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                <span>View PDF</span>
            </a>
        </li>
        @if(!$order->portal_delivered_date)
        <li>
            <button type="button" class="change-status-btn" data-id="{{ $order->id }}"
                style="cursor: pointer; text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px; border: none; width: 100%; text-align: left;">
                Change Status
            </button>
        </li>
        @endif
    </ul>
</div>
