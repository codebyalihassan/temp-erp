<div class="col-md-12" style="display: flex;width: 100%;gap: 1%;margin-bottom: 20px;">
    <span class="detailno" style="width: 94%;background: lightgray;padding: 10px 0;border-radius: 15px;font-weight: 900;font-size: 23px;text-align: center">Detail 1</span>
    <button type="button" class=" addRowBtn custom-btn btn btn-success"
            style="width: 3%;font-size: 31px;padding: 0px;">+
    </button>
</div>


<div class="col-md-4">
    <div class="form-group">
        <label class="font-weight-bold" for="product_type">Product
            Type:<span class="color">*</span></label>
        <select name="product_type[]" class="form-control  product-type"
                required>
            <option value="">Please Select Product Type</option>
            @foreach($product_type as $dt)
                <option data-product="{{ $dt->product->pluck("img_name","id")->toJson() }}"
                        value="{{ $dt->id }}">{{ $dt->name }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="col-md-4">
    <div class="form-group">
        <label class="font-weight-bold" for="product">Product:<span
                class="color">*</span></label>
        <select name="product[]" class="form-control product  " required>
            <option value="">Please Select Product</option>
        </select>
    </div>
</div>
<div class="col-md-4">
    <div class="form-group">
        <label class="font-weight-bold" for="job_name">Job Name:<span
                class="color">*</span></label>
        <input type="text" class="form-control" required name="job_name[]">
    </div>
</div>
<div class="col-md-12">
    <div class="form-group">
        <label class="font-weight-bold" for="comments">Comments:<span
                class="color">*</span></label>
        <input type="text" value="" name="comment[]" class="form-control">
        {{--                                                    {!! appendChat("pdf") !!}--}}
    </div>
</div>
