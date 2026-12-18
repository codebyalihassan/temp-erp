<div class="modal modal-success fade addRequestModal @if (@$pendingRequest) viewRequestModal @endif"
    tabindex="-1" @if (!@$pendingRequest) id="finishRequestModel" @endif role="dialog">
    <div class="modal-dialog modal-lg">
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
                    @endif Finish Request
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
                    <input type="hidden" name="request_type" value="finish">
                    <div class="mb-3">
                        <label class="form-label">Finish Name </label>
                        <input type="text" class="form-control" name="name" value="{{ @$pendingRequest->name }}"
                            @if (@$view) disabled @endif
                            @if (@$edit || !@$pendingRequest) required @endif>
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
                    <div class="mb-3">
                        <label class="form-label">Attribute </label>
                        <select name="finishing_attribute" class="form-control select2" style="width: 100%;"
                            @if (@$view) disabled @endif
                            @if (@$edit || !@$pendingRequest) required @endif>
                            <option value="">Please select</option>
                            @foreach ($finishingAttribute as $id => $name)
                                <option value="{{ $id }}" @if (@$pendingRequest->finishing_attribute == $id) selected @endif>{{ $name }}</option>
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

                    @if (@$view && @$products && $products->count() > 0 && !in_array($pendingRequest->status, [3, 4]))
                        <div class="mb-3" style="margin-top: 15px;">
                            <label class="form-label" style="font-weight: bold; display: block; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-bottom: 10px;">
                                Enable for Products:
                            </label>
                            
                            <div style="margin-bottom: 10px;">
                                <label style="cursor: pointer; font-weight: 600;">
                                    <input type="checkbox" id="selectAllProducts"> <strong>Select All Products</strong>
                                </label>
                            </div>
                            
                            <div style="max-height: 250px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px; background: #fafafa;">
                                @foreach ($products as $prod)
                                    <div class="checkbox-row" style="display: flex; align-items: center; justify-content: space-between; margin: 8px 0; padding-bottom: 6px; border-bottom: 1px solid #f1f1f1;">
                                        <label style="cursor: pointer; margin-bottom: 0; display: flex; align-items: center; gap: 8px;">
                                            <input type="checkbox" class="product-checkbox" value="{{ $prod->id }}" style="margin: 0;">
                                            <span>{{ $prod->img_name }}</span>
                                        </label>
                                        
                                        <select class="form-control product-select-type" data-prod-id="{{ $prod->id }}" style="width: 150px; height: 26px; padding: 2px 6px; font-size: 11px; margin: 0; display: none;">
                                            <option value="">Default</option>
                                            <option value="selected">Selected</option>
                                            <option value="permanent">Permanent Selected</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <script>
                            $(document).ready(function() {
                                $('#selectAllProducts').off('change').on('change', function() {
                                    $('.product-checkbox').prop('checked', this.checked).trigger('change');
                                });
                                $('.product-checkbox').off('change').on('change', function() {
                                    var $row = $(this).closest('.checkbox-row');
                                    var $select = $row.find('.product-select-type');
                                    if (this.checked) {
                                        $select.fadeIn(200);
                                    } else {
                                        $select.fadeOut(200).val('');
                                    }

                                    if ($('.product-checkbox:checked').length === $('.product-checkbox').length) {
                                        $('#selectAllProducts').prop('checked', true);
                                    } else {
                                        $('#selectAllProducts').prop('checked', false);
                                    }
                                });
                            });
                        </script>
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
