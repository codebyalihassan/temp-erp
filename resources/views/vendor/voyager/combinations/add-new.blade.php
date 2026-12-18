<div class="row">
    <input type="hidden" name="combination_detail_ids[]" value="{{@$detail->id}}">

    <div class="col-md-11">
        <h3 class="text-center bg-success"
            style="padding: 8px;border-radius: 7px;"><span class="comb-no">@if(isset($detail))
                    COMBINATION {{@$combination_key+1}}
                @else
                    COMBINATION 1
                @endif </span>
        </h3>
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-danger delete-comb"><span
                class="voyager-trash"></span></button>
    </div>
</div>
<div class="row">

    <div class="col-md-3">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Machine:<span
                    class="color">*</span></label>
            <select class="@if(@$first) select2 @endif form-control machine_id" name="machine_id[]">
                <option value="">--Please Select--</option>
                @foreach($machines as $machine)
                    {{--                            @dd($machine)--}}
                    <option value="{{$machine->id}}" @if(isset($detail) && @$detail->machine_id==@$machine->id)  selected @endif>{{$machine->name}}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-1">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Width:<span
                    class="color">*</span></label>
            <input type="text" required name="width[]"
                   placeholder="Width" class="form-control width"
                   value="@if(isset($detail)) {{@$detail->sheet_size_width}} @else 740 @endif ">
        </div>
    </div>
    <div class="col-md-1">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Cut OFF:<span
                    class="color">*</span></label>
            <input type="text" required name="cut_off[]"
                   placeholder="Cut OFF" class="form-control cut_off"
                   value="@if(isset($detail)) {{@$detail->sheet_size_cutoff}} @else 605 @endif">
        </div>
    </div>


    <div class="col-md-1">
        <div class="form-group">
            <label class="font-weight-bold" readonly="" for="name">Total Ups:
                <span class="color">*</span></label>
            <input type="number" readonly name="total_ups[]" required
                   placeholder="Total Ups" class="form-control total_ups" value="{{@$detail->total_ups}}">

        </div>
    </div>
    <div class="fire col-md-3" id="fire" data-dir="combinations">
        <label class="font-weight-bold col-md-5">File: <span
                class="color">*</span></label>
        <div class="progress  col-md-6 prog_set" id="">
            <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                      id='progressBar'></progress>
        </div>
        <input id="po_attachment" type="file" style=" background: none !important; "
               max="1" class="form-control firebase-upload-file" accept="application/pdf"
               name="">
       <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
        <input type="hidden" name="file[]" id="upic0" value="{{@$detail->ups_file_link}}" class="image-url-input">


    </div>
    <div class=" col-md-2">
        @if(!empty(@$detail->ups_file_link))
            <div class="col-md-12" style="margin-top:8px;">
                <a href="{{ @$detail->ups_file_link }}" target="_blank" rel="noopener">Open</a>
                <div style="margin-top:6px;">
                    <img
                            src="{{ @$detail->ups_file_link }}"
                            alt="UPS file"
                            style="max-width:260px;max-height:180px;border:1px solid #ddd;padding:3px;border-radius:4px;"
                            onerror="this.style.display='none';"
                    >
                </div>
            </div>
        @endif
    </div>
    </div>

<table class="table table-striped bg-dark dtable" id="myTable">
    <thead>
    <tr>
        <th style="display: none">Old Number</th>
        <th style="width: 40px;text-align: center">#</th>
        <th style="width: 800px;text-align: center">Product</th>
        <th style="width: 80px;text-align: center">Quantity</th>
        <th style="width: 80px;text-align: center">Up's</th>
        <th style="width: 50px;text-align: center">Action</th>
    </tr>
    </thead>
    <tbody class="products-table-body">
    @if(isset($detail->combination_detail_item))
        @foreach($detail->combination_detail_item as $item_key=> $item)
            @php
                $first = $item_key == 0 ? ['first' => true,'item_key'=>$item_key] : [];

            @endphp

            @include('vendor.voyager.combinations.add-new-product' ,$first)
        @endforeach
    @else

        @include('vendor.voyager.combinations.add-new-product',['first' => true])
    @endif

    </tbody>

</table>


<div class="row">
    <div class="col-md-12">
        <div class="form-group">
            <label class="font-weight-bold" for="name">
                Remarks:</label>
            <textarea class="form-control" name="remarks[]" rows="5">{{@$detail->remarks}}</textarea>
        </div>
    </div>
</div>

