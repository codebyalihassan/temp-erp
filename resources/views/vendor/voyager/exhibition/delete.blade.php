<div class="modal modal-danger fade" tabindex="-1" id="delete_modal{{$row->id}}" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{url('admin/landing-pages/'.$row->id)}}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" value="DELETE">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title pull-left"><i class="voyager-trash"></i> Are you sure you want to delete this record?</h4>
                </div>
                <div class="modal-footer">
                    <input type="submit" class="btn btn-danger pull-right delete-confirm" value="Yes, Delete it!">
                    <button type="button" class="btn btn-default pull-right" data-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>