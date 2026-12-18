@php
    $designers = \App\Models\User::whereHas('role', function ($q) {
                $q->where('name', 'designer');
            })->get();
@endphp
<div class="modal fade" id="changeDesignerModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"
                        aria-label="Close">
                    <span aria-hidden="true"></span></button>
                <h4 class="modal-title">Change Designer</h4>
            </div>

            <form id="changeDesignerForm" method="post">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-2">
                            <label>Designer</label>
                        </div>
                        <div class="col-md-1"></div>
                        <div class="col-md-9">
                            <select class="form-control" name="designer_id" id="designer">
                                <option value="">Please Select</option>
                                @foreach($designers as $designer)
                                    <option value="{{$designer->id}}">{{$designer->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">

                    <input type="submit" value="Change" class="btn btn-primary">

                    <button type="button" class="btn btn-default pull-left"
                            data-dismiss="modal">Close
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
