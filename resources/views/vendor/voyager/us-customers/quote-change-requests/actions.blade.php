@if($changeRequest->status === 'pending' && $canDecide)
    <div class="qcr-actions">
        <form action="{{ url('admin/quote-change-requests/' . $changeRequest->id . '/approve') }}" method="post" style="display:inline" onsubmit="return confirm('Apply these changes? Estimate and invoice will be cancelled. Quote will go to Created, changes will apply, then Proceed to Dieline will run.');">
            @csrf
            @if(!empty($fromPendingApprovals))
                <input type="hidden" name="from" value="pending-approvals">
            @endif
            <button type="submit" class="btn btn-success">Approve &amp; apply</button>
        </form>
        <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#qcr-reject-modal">Reject</button>
    </div>
    <div class="modal fade" id="qcr-reject-modal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ url('admin/quote-change-requests/' . $changeRequest->id . '/reject') }}" method="post">
                    @csrf
                    @if(!empty($fromPendingApprovals))
                        <input type="hidden" name="from" value="pending-approvals">
                    @endif
                    <div class="modal-header">
                        <h4 class="modal-title">Reject request #{{ $changeRequest->id }}</h4>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <label>Reason (optional)</label>
                        <textarea name="reject_reason" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@elseif($changeRequest->status === 'pending')
    <div class="alert alert-warning" style="margin: 0;">
        Approve / Reject will appear here when you are an <strong>admin / sale-head / supervisor / manager</strong>.
    </div>
@endif
