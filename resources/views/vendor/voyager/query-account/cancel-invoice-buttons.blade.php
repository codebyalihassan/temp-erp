@if (!$isCanceled)
    @if (checkUserRoles('admin'))
        @if ($isMerge)
            <li>
                <form onsubmit="return confirm('Are you sure to Cancel Merge Invoice?')"
                    action="{{ url("admin/query-account/{$invoice->id}/cancel-merge-invoice") }}" method="post">
                    @csrf
                    <button type="submit"
                        style="text-decoration: none;background: orangered;color:white; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-eye"></i>
                        <span>Cancel</span>
                    </button>
                </form>
            </li>
        @else
            <li>
                <a href="javascript:void(0)"
                    style="text-decoration: none;padding: 5px 2px 5px 3px;color: white;background: #f9212a;font-size: 12px;"
                    data-toggle="modal" data-target="#del" data-id="{{ $invoice->id }}"
                    data-ref_no="{{ $invoice->inv_ref }}">
                    <i class="voyager-trash"></i> <span>Cancel </span>
                </a>
            </li>
        @endif
    @elseif(checkUserRoles('sales') && !in_array($invoice->id,$pending_approval_ids) && $invoice->production_orders_count == 0)
        <li>
            <button type="submit" class="request-for-cancel" data-id="{{$invoice->id}}"
                    onclick="handeRequestForCancelInvoice(this)"
                    style="text-decoration: none;padding: 5px 2px 5px 3px; color: white;background: #f9212a;font-size: 12px;border: none;width: 100%;text-align: left;">
                <i class="voyager-trash"></i> <span>Cancel Request </span>
            </button>
        </li>
    @endif
@endif
