@if(@$order_detail)
    @php $pdf = $designFiles->where("query_detail_id",$order_detail->id)->first();@endphp
    <div class="col-md-12" style="padding-top: 20px">
        <h3 class=" "
            style="padding: 8px;border-radius: 7px;background-color: rgb(222, 222, 222)">
            Work Order Detail</h3>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label>Select Designer</label>
            <select name="designer_name" required data-id="{{$order_detail->id}}" class="form-control designers">
                <opion value="">Please Select</opion>
            @if(@$designers)
                @foreach($designers as $designer_id => $designerName)
                    <option value="{{$designer_id}}"
                            @if($pdf && $pdf->designer_name == $designer_id) selected @endif
                    >{{$designerName}}</option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-8" id="fire">
        <label class="font-weight-bold col-md-5">File: </label>
        <div class="progress  col-md-6 prog_set" id="" style="border: 1px solid;">
            <div class="progress-bar" role="progressbar"
                 aria-valuemin="0" aria-valuemax="100" id="progress0">
            </div>
        </div>
        <input id="po_attachment" type="file" onclick="fget(this, ok)" max="1"
               class="form-control" accept="application/pdf" name="" style="border: 1px solid;">
        <input type="hidden" name="file" id="upic0" class="upic design-files" data-id="{{$order_detail->id}}"
               @if($pdf) value="{{$pdf->file}}" @endif

        >
        @if($pdf && $pdf->file)
            <input type="text" class="form-control" value="{{$pdf->file}}">
        @endif
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Design Attribute</label>
            <textarea name="design_attribute" data-id="{{$order_detail->id}}" class="form-control design_attribute">{{$pdf ? $pdf->design_attribute : ""}}</textarea>
        </div>
    </div>
@endif
