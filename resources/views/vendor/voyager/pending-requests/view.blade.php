@if($pendingRequest->request_type == "product")
    @include('vendor.voyager.pending-requests.product-request-modal')
@elseif($pendingRequest->request_type == "finish")
    @include('vendor.voyager.pending-requests.finish-request-modal')
@elseif($pendingRequest->request_type == "material")
    @include('vendor.voyager.pending-requests.material-request-modal')
@endif