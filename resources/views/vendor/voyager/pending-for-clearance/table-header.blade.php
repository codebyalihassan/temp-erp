<tr>


    <th style="width: 85px;">
        Invoice No
    </th>
    <th style="width: 85px;">
        Query Ref
    </th>
    <th>
        Name
    </th>
    <th>
        Company Name
    </th>

    <th>
        Invoice Price/Invoice
    </th>
    <th>
        Amount Paid
    </th>


    <th>
        Sale Representative
    </th>
    <th>
        Order Date
    </th>

    @if(@$completedata==1)
        <th>
           Total Complete Details
        </th>

    @else
        <th>
            Status
        </th>
    <th>
        Work Order Status
    </th>
    @endif

    <th>
        Payment Status
    </th>
    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>

</tr>
