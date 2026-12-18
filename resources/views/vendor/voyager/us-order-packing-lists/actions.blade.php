@php
$itemId = $item->id;
$invStatus = $item->inv_status;
$changeShipment = $item->change_shipment;
$isSingleCartonDelivered  = $item->is_single_carton_delivered;
$cartonsCount = $item->cartons_count;
@endphp
<div class="dropdown">
    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions
        <span class="caret"></span></button>
    <ul class="dropdown-menu">
        <li>
            <a target="_blank" href="{{ url('/admin/us-order-packing-lists/' . $itemId) }}"
                style="text-decoration: none;background: #14b3b3;color:white; font-size: 12px;padding: 5px 7px">
                <i class="voyager-eye"></i> <span>View Packing List</span>
            </a>
        </li>
        <li>
            <a href='{{ url("admin/us-order-packing-lists/{$itemId}/print") }}'
                style="text-decoration: none;background: #b214b3;color:white; font-size: 12px;padding: 5px 7px">
                <i class="voyager-eye"></i> <span>Print Label</span>
            </a>
        </li>
        @if (checkUserRoles('packing_list_manager', 'admin'))
            <li>
                <a target="_blank" href="{{ url('/admin/us-order-packing-lists/' . $itemId . '/cartons-scanning') }}"
                    style="text-decoration: none;background: #14b3b3;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Cartons</span>
                </a>
            </li>
        @elseif(checkUserRoles('logistic', 'admin'))
            <li>
                <a target="_blank" href="{{ url('/admin/us-order-packing-lists/' . $itemId . '/shipment-scanning') }}"
                    style="text-decoration: none;background: #14b3b3;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Shipment Scanning</span>
                </a>
            </li>
        @endif
        @php
            $isCartonScanned = 1;
        @endphp


        @if ($invStatus == 3)
            @if (checkUserRoles('admin', 'packing_list_manager') && $item->change_shipment == 1 && (checkUserRoles('packing_list_manager') || (checkUserRoles('logistic') && $isShipmentScanned)))
                <li>
                    <a href='{{ url("admin/us-order-packing-lists/{$itemId}/gatepass") }}'
                        style="text-decoration: none;background: #2614b3;color:white; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-eye"></i> <span>Print Gatepass</span>
                    </a>
                </li>
            @endif

        @endif

        @if (in_array($invStatus, [3, 4]) && checkUserRoles('admin', 'logistic', 'accountant', 'assistant-accountant'))
            <li>
                <a href="{{ url('/admin/tracking/' . $itemId . '/edit') }}"
                    style="text-decoration: none;background: #14b3b3;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Edit Shipment</span>
                </a>
            </li>
        @endif


        @if (in_array($invStatus, [3, 4]) && $changeShipment == 1)
            <li>
                <a href='{{ url("admin/us-order-packing-lists/{$itemId}/download_pdf") }}'
                    style="text-decoration: none;background: #f39c12;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Download Packing List</span>
                </a>
            </li>
        @endif
        @if (checkUserRoles('admin', 'logistic', 'accountant','logistic-manager', 'logistic-print247', 'packing_list_manager','assistant-accountant','colorwing-manager') && $invStatus == 0 )
            <li>
                <a href='{{ url("admin/us-order-packing-lists/{$itemId}/edit") }}'
                    style="text-decoration: none;background: #17a2b8;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-edit"></i> <span>Edit Packing List</span>
                </a>
            </li>
        @endif
        @if ($user->hasRole('admin') || ($invStatus == 0 && $user->hasRole('logistic')))
            <li>
                <a href=""
                    style="text-decoration: none;background: red;color:white; font-size: 12px;padding: 5px 7px"
                    class="delete-packing" data-id="{{ $itemId }}">
                    <i class="voyager-trash"></i> <span>Cancel</span>
                </a>
            </li>
        @endif
        @if (checkUserRoles('it_department') && !$isSingleCartonDelivered && (int) $cartonsCount > 0)
            <li>
                <button style="text-decoration: none;background: red;color:white; font-size: 12px;padding: 5px 7px"
                    class="del-scanning-btn" data-id="{{ $itemId }}">
                    <i class="voyager-trash"></i> <span>Delete Scanning</span>
                </button>
            </li>
        @endif
        @if ($invStatus !== 4)
            <li>
                <a href='{{ url("admin/us-order-packing-lists/{$itemId}/gate-out-clear") }}'
                    style="text-decoration: none;background: mediumpurple;color:white; font-size: 12px;padding: 5px 7px"
                    class="gate-out-clear-btn" data-id="{{ $itemId }}"
                    data-url='{{ url("admin/us-order-packing-lists/{$itemId}/gate-out-clear") }}'>
                    <i class="voyager-trash"></i> <span>Gate Out Clear</span>
                </a>
            </li>
        @endif
        @if (checkUserRoles('admin'))
            <li>
                <a href='{{ url("admin/us-order-packing-lists/{$itemId}/download_pdf?dev=1") }}'
                    style="text-decoration: none;background: #f39c12;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Download PL Product Code</span>
                </a>
            </li>
            <li>
                <a href='{{ url("admin/us-order-packing-lists/{$itemId}/print?dev=1") }}'
                    style="text-decoration: none;background: #b214b3;color:white; font-size: 12px;padding: 5px 7px">
                    <i class="voyager-eye"></i> <span>Print Label Product Code</span>
                </a>
            </li>
        @endif
    </ul>
</div>
