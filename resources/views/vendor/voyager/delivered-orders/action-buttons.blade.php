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
        @if (checkUserRoles('developer') && (int) $order->is_delivered !== 1)
            <li>
                <button type="button" class="force-delivered-btn" data-order-id="{{ $order->id }}"
                    data-order-ref="{{ $order->order_ref }}"
                    style="text-decoration: none;color: white;background: #198754;font-size: 12px;padding: 5px 7px;border:none;width:100%;text-align:left;">
                    <span>Force Delivered</span>
                </button>
            </li>
        @endif
    </ul>
</div>
