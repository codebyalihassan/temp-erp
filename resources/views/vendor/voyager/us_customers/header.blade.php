<tr>
    <th>Id</th>
    <th>Company Name</th>
    <th>Name</th>
    <th>Rep Name</th>
    <th>Phone#</th>
    <th>Email</th>
    <th>City</th>
    <th>State</th>
    <th>Zip Code</th>
    @if(checkUserRoles("admin"))
        <th>Credit Card</th>
        <th>Odoo ID</th>
    @endif
    <th>Status</th>
    <th>Customer SaleRep Status</th>
    <th>Zoho Ref ID</th>
    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
</tr>
