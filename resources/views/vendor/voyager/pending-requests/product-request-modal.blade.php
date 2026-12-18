<div class="modal modal-success fade addRequestModal @if (@$pendingRequest) viewRequestModal @endif"
    tabindex="-1" @if (!@$pendingRequest) id="productRequestModel" @endif role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">
                    @if (@$pendingRequest)
                        @if (@$edit)
                            Edit
                        @else
                            View
                        @endif
                    @else
                        Add New
                    @endif Product Request
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('voyager::generic.close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form class="addRequestForm" enctype="multipart/form-data" data-id="{{ @$pendingRequest->id }}">
                <div class="modal-body">
                    <div class="error"></div>
                    @csrf
                    @if (@$edit || @$uploadImage)
                        @method('PUT')
                    @endif
                    <input type="hidden" name="request_type" value="product">
                    <input type="hidden" name="image_base64">


                    <!-- Product Name -->
                    <div class="form-group">
                        <label class="control-label" for="name">Product Name <span class="color">*</span></label>
                        <input type="text" class="form-control" name="name" placeholder="Product Name"
                            value="{{ @$pendingRequest->name }}" @if (checkUserRoles('sales') || @$pendingRequest->name == null) required @endif
                            @if (@$view || @$uploadImage) disabled @endif>
                    </div>


                    <!-- File Type -->
                    <div class="form-group">
                        <label class="control-label">Category <span class="color">*</span></label>
                        <select class="form-control select2" name="file_type_id" style="width: 100%;"
                            @if (checkUserRoles('sales') || @$pendingRequest->name == null) required @endif
                            @if (@$uploadImage || @$view) disabled @endif>
                            <option value="">Select One</option>
                            @foreach ($fileTypes as $id => $name)
                                <option value="{{ $id }}" @if (@$pendingRequest->file_type_id == $id) selected @endif>
                                    {{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if (@$uploadImage || @$view)
                    <input type="hidden" name="file_type_id" value="{{ @$pendingRequest->file_type_id }}">
                    <input type="hidden" name="name" value="{{ @$pendingRequest->name }}">
                    @endif

                    @if (checkUserRoles('dieline', 'admin') || @$pendingRequest->image != null)

                    

                        @if (@$uploadImage|| @$view || checkUserRoles('admin'))
                            <!-- Image Upload -->
                            <div class="form-group">
                                <label class="control-label" for="file">Image <span class="color">*</span></label>
                                <input type="file" name="img" id="file" accept="image/*"
                                    class="form-control" @if (@$uploadImage && @$pendingRequest->image == null) required @endif
                                    @if (@$view || @$edit) disabled @endif>
                            </div>
                        @endif

                        <!-- Image Display -->
                        <div class="form-group image-preview"
                            @if (!@$pendingRequest->image) style="display: none;" @endif>
                            <label class="control-label">Current Image:</label>
                            <div class="image-preview-container" style="margin-top: 10px;">
                                <img @if(@$pendingRequest->image) src="{{ asset('storage/' . @$pendingRequest->image) }}" @endif alt="Product Image"
                                    class="img-responsive"
                                    style="max-width: 300px; max-height: 300px; border: 1px solid #ddd; border-radius: 5px; padding: 5px;">
                            </div>
                        </div>


                        @if (@$uploadImage || @$view || checkUserRoles('admin'))
                        <!-- Dimensions -->
                        <div class="form-group">
                            <label class="control-label">No Of Dimensions</label>
                            <select class="form-control select2 dimension" id="dimension" onchange="addDimension(this)"
                                name="dimension" style="width: 100%;" @if (@$uploadImage) required @endif
                                @if (@$view || @$edit) disabled @endif>
                                <option value="">Select One</option>
                                @foreach (range(1, 6) as $number)
                                    <option value="{{ $number }}"
                                        @if (@$pendingRequest->dimension == $number) selected @endif>{{ $number }} Dimension
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Dynamic Dimensions -->
                        <div id="newRowForDimension" class="row">
                            @if (@$pendingRequest->dimension_name)
                                @foreach (json_decode(@$pendingRequest->dimension_name) as $dimension)
                                    <div class="col-md-3"><label>Dimension {{ $loop->iteration }}</label><input
                                            type="text" name="dimension_name[]"
                                            @if (@$view || @$edit) disabled @endif
                                            @if (@$uploadImage) required @endif class="form-control"
                                            value="{{ $dimension }}"></div>
                                @endforeach
                            @endif
                        </div>
                        @endif
                    @endif
                    @if (@$pendingRequest)
                        <div class="form-group">
                            <label class="control-label">Status:</label>
                            <span
                                class="custom-status-{{ $statuses[$pendingRequest->status] }}">{{ $statuses[$pendingRequest->status] }}</span>
                        </div>
                    @endif
                    
                    {{-- Show Finishes Selection for Product Requests with Status 1 (Pending Manager) or View Only for Status 5 --}}
                    @if (@$view && @$pendingRequest && $pendingRequest->request_type == "product" && in_array($pendingRequest->status, [1, 5]) && isset($finishes) && $finishes)
                        <div class="form-group" style="margin-top: 15px; border-top: 2px solid #ddd; padding-top: 10px;">
                            <label class="control-label" style="font-weight: bold; font-size: 13px; margin-bottom: 10px;">
                                Select Finishes for Product
                            </label>
                            
                            <div id="finishes-selection-container" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px;">
                                @php
                                    $finishesArray = is_array($finishes) ? $finishes : $finishes->toArray();
                                    $attrKeys = array_keys($finishesArray);
                                    $middle = ceil(count($attrKeys) / 2);
                                    $firstHalf = array_slice($attrKeys, 0, $middle, true);
                                    $secondHalf = array_slice($attrKeys, $middle, null, true);
                                @endphp
                                <div class="row">
                                    <div class="col-md-6" style="padding: 0 8px;">
                                        @foreach($firstHalf as $attrName)
                                            @php $attributeFinishes = $finishesArray[$attrName]; @endphp
                                            <div class="finishing-attribute-group" style="margin-bottom: 12px;">
                                                <h6 style="font-weight: bold; color: #333; margin-bottom: 6px; padding: 5px 8px; background-color: #f5f5f5; border-radius: 3px; font-size: 11px;">
                                                    {{ ucwords(str_replace('_', ' ', $attrName)) }}
                                                </h6>
                                                <div style="padding-left: 8px;">
                                                    @foreach($attributeFinishes as $finish)
                                                        @php
                                                            $finishId = is_object($finish) ? $finish->id : $finish['id'];
                                                            $finishName = is_object($finish) ? $finish->name : $finish['name'];
                                                            $isSelected = isset($selectedFinishes[$finishId]) && $selectedFinishes[$finishId]['enabled'] ?? false;
                                                            $selectType = $selectedFinishes[$finishId]['select_type'] ?? '';
                                                        @endphp
                                                        <div class="finish-option-item" style="margin-bottom: 6px; padding: 5px; border: 1px solid #e0e0e0; border-radius: 3px;">
                                                            <label style="font-weight: normal; cursor: pointer; display: flex; align-items: center; margin-bottom: 3px; font-size: 11px;">
                                                                <input type="checkbox" 
                                                                       name="selected_finishes[{{ $finishId }}][enabled]" 
                                                                       value="1" 
                                                                       class="finish-checkbox" 
                                                                       data-finish-id="{{ $finishId }}"
                                                                       {{ $isSelected ? 'checked' : '' }}
                                                                       {{ $pendingRequest->status == 5 ? 'disabled' : '' }}
                                                                       style="margin-right: 6px; width: 14px; height: 14px;">
                                                                <span style="flex: 1; font-size: 11px;">{{ $finishName }}</span>
                                                            </label>
                                                            <select name="selected_finishes[{{ $finishId }}][select_type]" 
                                                                    class="form-control finish-select-type" 
                                                                    data-finish-id="{{ $finishId }}"
                                                                    {{ $pendingRequest->status == 5 ? 'disabled' : '' }}
                                                                    style="margin-left: 20px; width: calc(100% - 20px); display: {{ $isSelected ? 'block' : 'none' }}; font-size: 10px; padding: 2px 6px; height: 26px;">
                                                                <option value="">Please Select</option>
                                                                <option value="selected" {{ $selectType == 'selected' ? 'selected' : '' }}>Selected</option>
                                                                <option value="permanent_selected" {{ $selectType == 'permanent_selected' ? 'selected' : '' }}>Permanent Selected</option>
                                                            </select>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="col-md-6" style="padding: 0 8px;">
                                        @foreach($secondHalf as $attrName)
                                            @php $attributeFinishes = $finishesArray[$attrName]; @endphp
                                            <div class="finishing-attribute-group" style="margin-bottom: 12px;">
                                                <h6 style="font-weight: bold; color: #333; margin-bottom: 6px; padding: 5px 8px; background-color: #f5f5f5; border-radius: 3px; font-size: 11px;">
                                                    {{ ucwords(str_replace('_', ' ', $attrName)) }}
                                                </h6>
                                                <div style="padding-left: 8px;">
                                                    @foreach($attributeFinishes as $finish)
                                                        @php
                                                            $finishId = is_object($finish) ? $finish->id : $finish['id'];
                                                            $finishName = is_object($finish) ? $finish->name : $finish['name'];
                                                            $isSelected = isset($selectedFinishes[$finishId]) && $selectedFinishes[$finishId]['enabled'] ?? false;
                                                            $selectType = $selectedFinishes[$finishId]['select_type'] ?? '';
                                                        @endphp
                                                        <div class="finish-option-item" style="margin-bottom: 6px; padding: 5px; border: 1px solid #e0e0e0; border-radius: 3px;">
                                                            <label style="font-weight: normal; cursor: pointer; display: flex; align-items: center; margin-bottom: 3px; font-size: 11px;">
                                                                <input type="checkbox" 
                                                                       name="selected_finishes[{{ $finishId }}][enabled]" 
                                                                       value="1" 
                                                                       class="finish-checkbox" 
                                                                       data-finish-id="{{ $finishId }}"
                                                                       {{ $isSelected ? 'checked' : '' }}
                                                                       {{ $pendingRequest->status == 5 ? 'disabled' : '' }}
                                                                       style="margin-right: 6px; width: 14px; height: 14px;">
                                                                <span style="flex: 1; font-size: 11px;">{{ $finishName }}</span>
                                                            </label>
                                                            <select name="selected_finishes[{{ $finishId }}][select_type]" 
                                                                    class="form-control finish-select-type" 
                                                                    data-finish-id="{{ $finishId }}"
                                                                    {{ $pendingRequest->status == 5 ? 'disabled' : '' }}
                                                                    style="margin-left: 20px; width: calc(100% - 20px); display: {{ $isSelected ? 'block' : 'none' }}; font-size: 10px; padding: 2px 6px; height: 26px;">
                                                                <option value="">Please Select</option>
                                                                <option value="selected" {{ $selectType == 'selected' ? 'selected' : '' }}>Selected</option>
                                                                <option value="permanent_selected" {{ $selectType == 'permanent_selected' ? 'selected' : '' }}>Permanent Selected</option>
                                                            </select>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            
                            @if(checkUserRoles('supervisor', 'admin') && $pendingRequest->status == 1)
                                <button type="button" 
                                        id="saveFinishesBtn" 
                                        class="btn btn-primary btn-sm" 
                                        style="margin-top: 10px; font-size: 12px; padding: 5px 12px;"
                                        data-request-id="{{ $pendingRequest->id }}">
                                    <i class="voyager-check"></i> Save Selected Finishes
                                </button>
                            @endif
                            @if($pendingRequest->status == 5)
                                <div class="alert alert-info" style="margin-top: 10px; font-size: 11px; padding: 8px;">
                                    <i class="voyager-info"></i> Finishes have been selected and are pending approval. Status will change after approval.
                                </div>
                            @endif
                        </div>
                    @endif

                </div>

                <div class="modal-footer">
                    @if (!@$pendingRequest || (@$edit || @$uploadImage))
                        <button type="button" class="btn btn-default"
                            data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                        <button type="submit" class="btn btn-success">Save</button>
                    @endif
                    @if (
                        @$view &&
                            checkUserRoles('supervisor', 'it_department', 'admin', 'developer') &&
                            @$pendingRequest->status != 3 &&
                            @$pendingRequest->status != 4)
                        @if ($pendingRequest->status == 5 && $pendingRequest->request_type == "product")
                            {{-- Status 5: Pending Finishes - Can forward to IT or reject --}}
                            @if (checkUserRoles('supervisor', 'admin', 'it_department'))
                                <button data-id='{{ $pendingRequest->id }}' data-status='2'
                                    class='change-status-request btn btn-success'>
                                    Forward to IT</button>
                            @endif
                            @if (checkUserRoles('supervisor', 'admin', 'it_department'))
                                <button data-id='{{ $pendingRequest->id }}' data-status='4'
                                    class='change-status-request btn btn-danger'>
                                    Reject</button>
                            @endif
                        @elseif ($pendingRequest->status == 6)
                            {{-- Status 6: Pending IT Approval - developer only --}}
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
                        @elseif ($pendingRequest->status == 2)
                            {{-- Status 2: Pending IT Dept - Admin approve → Pending IT Approval --}}
                            @if (checkUserRoles('admin'))
                                <button data-id='{{ $pendingRequest->id }}' data-status='6'
                                    class='change-status-request btn btn-success'>
                                    Approve</button>
                            @endif
                            @if (checkUserRoles('it_department', 'admin'))
                                <button data-id='{{ $pendingRequest->id }}' data-status='4'
                                    class='change-status-request btn btn-danger'>
                                    Reject</button>
                            @endif
                        @elseif ($pendingRequest->status == 1)
                            {{-- Status 1: Pending Manager - Original logic for non-products --}}
                            @if (checkUserRoles('it_department')  || ($pendingRequest->request_type != "product" && (checkUserRoles('it_department') || checkUserRoles('supervisor'))))
                                @if (checkUserRoles('it_department') || ($pendingRequest->request_type != "product" && checkUserRoles('supervisor', 'admin')))
                                    <button data-id='{{ $pendingRequest->id }}' data-status='6'
                                        class='change-status-request btn btn-success'>
                                        Approve</button>
                                @endif
                            @endif
                            @if(checkUserRoles('it_department') || ($pendingRequest->request_type != "product" && checkUserRoles('supervisor')))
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

