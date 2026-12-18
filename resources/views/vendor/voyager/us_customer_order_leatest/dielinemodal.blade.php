<div class="modal fade" id="dieline"  style="top: 5%">
    <div class="modal-dialog modal-md" style="margin: 0px;width: 35%;padding: 0px;">
        <div class="modal-content" style="width: 100%;">
            <div class="modal-body">
                <form action="{{ url('admin/us-customer-order-latests/create_order') }}" method="post"
                      enctype="multipart/form-data">
                    {{ csrf_field() }}
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title alert alert-danger"
                            style="text-align: center; margin-bottom: 0px;"><strong
                                style="font-weight: bold;">Note!</strong> Check Dieline</h4>
                    </div>
                    <div id="asslide">
                        <!-- Your carousel code goes here -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
