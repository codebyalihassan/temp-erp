<div class="modal modal-success fade addRequestModal @if (@$pendingRequest) viewRequestModal @endif"
    tabindex="-1" @if (!@$pendingRequest) id="materialRequestModel" @endif role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" style="margin: 0;">
                    @if (@$pendingRequest)
                        @if (@$edit)
                            Edit
                        @else
                            View
                        @endif
                    @else
                        Add New
                    @endif Material Request
                </h4>
                <button type="button" class="close" data-dismiss="modal"
                    aria-label="{{ __('voyager::generic.close') }}"><span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form class="addRequestForm" enctype="multipart/form-data" data-id="{{ @$pendingRequest->id }}">
                <div class="modal-body">
                    <div id="response-save" class="text-danger"></div>
                    <div class="error"></div>
                    @csrf
                    @if (@$edit)
                        @method('PUT')
                    @endif
                    <input type="hidden" name="request_type" value="material">
                    <div class="mb-3">
                        <label class="form-label">Material Name </label>
                        <input type="text" class="form-control" name="name" value="{{ @$pendingRequest->name }}"
                            @if (@$view) disabled @endif
                            @if (@$edit || !@$pendingRequest) required @endif>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Thickness </label>
                        <input type="text" class="form-control" name="thickness" value="{{ @$pendingRequest->thickness }}"
                            @if (@$view) disabled @endif>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Grammage</label>
                        <input type="text" class="form-control" name="grammage" value="{{ @$pendingRequest->grammage }}"
                            @if (@$view) disabled @endif>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="file_type_id" class="form-control select2" style="width: 100%;"
                            @if (@$view) disabled @endif
                            @if (@$edit || !@$pendingRequest) required @endif>
                            <option value="">Please select</option>
                            @foreach ($fileTypes as $id => $name)
                                <option value="{{ $id }}" @if (@$pendingRequest->file_type_id == $id) selected @endif>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if (@$pendingRequest)
                        <div class="form-group">
                            <label class="control-label">Status:</label>
                            <span
                                class="custom-status-{{ $statuses[$pendingRequest->status] }}">{{ $statuses[$pendingRequest->status] }}</span>
                        </div>
                    @endif
                    <!-- end form -->
                </div>
                {{-- make these button at the edge of the modal both side --}}


                <div class="modal-footer">
                    @if (!@$pendingRequest || @$edit)
                        <button type="button" class="btn btn-default"
                            data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                        <button type="submit" class="btn btn-success">Save</button>
                    @endif
                    @if (
                        @$view &&
                            checkUserRoles('supervisor', 'it_department', 'sales', 'developer', 'admin') &&
                            @$pendingRequest->status != 3 &&
                            @$pendingRequest->status != 4)
                        @if ($pendingRequest->status == 6)
                            @if (checkUserRoles('developer'))
                                <button data-id='{{ $pendingRequest->id }}' data-status='3'
                                    class='change-status-request btn btn-success'>
                                    IT Approve</button>
                            @endif
                            @if (checkUserRoles('developer', 'admin'))
                                <button data-id='{{ $pendingRequest->id }}' data-status='4'
                                    class='change-status-request btn btn-danger'>
                                    Reject</button>
                            @endif
                        @elseif (checkUserRoles('it_department', 'supervisor', 'admin'))
                            @if (checkUserRoles('it_department', 'admin') || $pendingRequest->status == 1)
                                <button data-id='{{ $pendingRequest->id }}' data-status='6'
                                    class='change-status-request btn btn-success'>
                                    Approve</button>
                            @endif
                            @if(checkUserRoles('it_department', 'admin') || $pendingRequest->status == 1)
                            <button data-id='{{ $pendingRequest->id }}' data-status='4'
                                class='change-status-request btn btn-danger'>
                                Reject</button>
                            @endif
                        @endif
                    @endif
                </div>
            </form>
        </div><!-- /.modal-content -->
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->
