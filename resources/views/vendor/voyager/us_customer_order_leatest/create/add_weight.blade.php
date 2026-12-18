<style>
    .prog_set {
        padding-left: 0px;
        padding-right: 0px;
        padding-top: 1px;
        margin-bottom: 0;
        margin-top: 4px;
    }

    .progress, .progress > .progress-bar, .progress .progress-bar, .progress > .progress-bar .progress-bar {
        border-radius: 7px;


    }
</style>
<div class="col-md-12">
    <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Dieline / Weight </h3>
</div>

<input type="hidden" value="{{$order_detail->id}}" name="editid[]">
<div class="col-md-12">
    <div class="form-group">
        <div class="row">
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <label class="font-weight-bold" for="name">Area:</label>
                <input style="width: 100%"  class="form-control input-area " min="0"
                       value="{{@$order_detail->area}}" readonly type="number"
                       step="any" name="area[]">
            </div>

            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-1 col-sm-1 col-xs-1"></div>
            <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-3 col-sm-3 col-xs-3">
                <label class="font-weight-bold" for="name">Weight: <span class="color">*</span></label>
                <input style="width: 100%"  class="form-control input-area " min="0"
                       value="{{@$order_detail->single_unit_weight}}" required type="number"
                       step="any" name="single_unit_weight[{{$order_detail->id}}]">
            </div>
        </div>
    </div>
</div>


