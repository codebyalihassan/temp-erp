<div class="table-responsive">
    <table class="table table-hover tablemain"
           style="width: 100% !important;">
        <thead>
        <tr>
            <th>Referral</th>
            <th>Amount</th>
            <th>Transaction Type</th>
            <th>Date</th>
            <th>Pay By</th>
                <th>Action</th>
        </tr>
        </thead>
        <tbody>
        @foreach($transactions as $transaction)
            <tr>
                <td>{{@$transaction->referral->name}}</td>
                <td>{{number_format($transaction->amount)}}</td>
                <td>{{ucwords(str_replace("_"," ",$transaction->transaction_type))}}</td>
                <td>{{date('d-m-Y', strtotime($transaction->created_at))}}</td>
                <td>{{@$transaction->user->name}}</td>
                <td class="no-sort no-click bread-actions">

                    @if(checkUserRoles("admin"))
                        <form onsubmit="return confirm('Are you sure to want to delete this transaction?')" action="{{url("admin/referral-transactions/$transaction->id")}}" method="post">
                            @csrf
                            @method("DELETE")
                            <button type="submit" title="Delete" class="btn btn-sm btn-danger pull-right">
                                <i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">Delete</span>
                            </button>
                        </form>

                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="customTransactionLoader" style="display: none"><div class="spinner"></div></div>
