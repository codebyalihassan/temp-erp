<div class="table-responsive">
    <table class="table table-hover tablemain"
           style="width: 100% !important;">
        <thead>
        <tr>
            <th>Company Name</th>
            <th>Name</th>
            <th>Rep Name</th>
            <th>Phone#</th>
            <th>Email</th>
            <th>City</th>
            <th>State</th>
            <th>Zip</th>
            <th>Commission</th>
        </tr>
        </thead>
        <tbody>
        @foreach($referral->customers as $customer)
            <tr>
                <td>{{$customer->company_name}}</td>
                <td>{{$customer->name}}</td>
                <td>{{$customer->representative_name->name}}</td>
                <td>{{$customer->phone_no}}</td>
                <td>{{$customer->email}}</td>
                <td>{{str_limit($customer->city,30)}}</td>
                <td>{{$customer->state}}</td>
                <td>{{$customer->zipcode}}</td>
                <td>{{$customer->referral_commission}} %</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="customTransactionLoader" style="display: none"><div class="spinner"></div></div>
