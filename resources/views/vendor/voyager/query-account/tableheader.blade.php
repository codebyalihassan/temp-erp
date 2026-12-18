<tr>
    <th>
        Representative
    </th>
    <th>
        Invoice
    </th>
    <th>
        Project
    </th>
    <th>
        Query
    </th>
    <th>
        Name
    </th>
    <th>
        Company
    </th>
    <th>
        State
    </th>

    <th>
        Amount
    </th>
    <th>
        Paid
    </th>
    <th>
        Date
    </th>
    <th>
        Details
    </th>
    @if(checkUserRoles("admin","accountant"))
        <th>
            Odoo ID
        </th>
    @endif
    <th>
        Payment Status
    </th>
    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
</tr>
