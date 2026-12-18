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
    <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">Dieline </h3>
</div>

<input type="hidden" value="{{$order_detail->id}}" name="editid[]">
<div class="col-md-12">
    @php $takeArea = $takeWeight = false; @endphp

    @if($order_detail->type > 4)
        @if(@$order_detail->material->gram > 0)
            @php $takeArea = true; @endphp
        @else
            @php $takeWeight = true; @endphp
        @endif
    @else
    @endif

    @if($order_detail->type==1)
        <div class="row">
            <div class="col-md-12 col-sm-12">
                <ul>
                    <li style="font-size: 15px">Area: <span
                            class="area_a">{{$order_detail->area_calculate_check['a']}}</span></li>
                    <li style="font-size: 15px">Short Area: <span
                            class="area_sa">{{$order_detail->area_calculate_check['sa']}}</span></li>
                </ul>
            </div>
        </div>
    @endif

    <div class="row">
        @if($order_detail->type < 4 || $takeArea)
            <div class="col-md-3 col-sm-3 col-xs-3">
                <label class="font-weight-bold" for="name">Area: <span class="color">*</span></label>
                <input style="width: 100%" class="form-control input-area " min="0"
                       value="{{@$order_detail->area}}" @if($takeArea) required @else readonly @endif type="number"
                       step="any" name="area[{{$order_detail->id}}]">
            </div>
        @endif
        @if($takeWeight)
            <div class="col-md-3 col-sm-3 col-xs-3">
                <label class="font-weight-bold" for="name">Weight: <span class="color">*</span></label>
                <input style="width: 100%" class="form-control input-area " min="0"
                       value="{{@$order_detail->weight_calculate_other}}" required type="number"
                       step="any" name="weight_calculate_other[{{$order_detail->id}}]">
            </div>
        @endif
        <div class="col-md-6 col-sm-6 col-xs-6">
            <div class=" fire" id="fire">
                <div class="col-md-6 ">
                    <label class="font-weight-bold" for="name">File:<span class="color">*</span></label>
                </div>
                <div class="col-sm-12 fire" style="    display: flex;position: relative;">
                    <div>
                        <input type='file' data-detail-id="{{@$order_detail->id}}"
                               data-action="{{@$order_detail->type}}" accept="image/jpeg,image/jpg"
                               class='imageInput firebase-upload-file' id=''
                               @if(in_array(@$order_detail->type,[1,4]) && !@$order_detail->file) required @endif
                               name=''>
                        <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                        <progress value='0' max='100' id='progressBar'></progress>
                    </div>
                    @if(@$order_detail->file)
                    <img style="position: absolute; right: 5px; bottom: 2px;"
                         src="{{$order_detail->file}}" class="imgpreview" height="100%" width="30%">
                    @endif
                    <input type='hidden' class='image-url-input verifyimages' value="{{@$order_detail->file}}"
                           name="img[]">
                </div>
                @if(isset($order_detail->file))
                    <input class="form-control form-control-sm input-file-link " readonly
                           value="{{@$order_detail->file}}">
                @endif
            </div>
        </div>
    </div>
    <div class="row">
        @if($order_detail->type < 4)
            <div class="col-md-4 col-sm-4 col-xs-4">
                <label class="font-weight-bold" for="name">CAD No.: <span class="color">*</span></label>
                <input style="width: 100%" class="form-control" min="0" readonly
                       value="{{@$order_detail->pdf->cad_no}}">
            </div>
        @endif
    </div>
    <div class="row">
        @if($admin_setting->status == 0 && $order_detail->type == 1)
            @for($i = 1; $i <= 3; $i++)
                @php $column = 'dfx_firebase_file'; $column = $i == 1 ? $column : $column."_".$i; @endphp
                @if(@$order_detail->$column != null)
                    <div class="col-md-6">
                        <label class="font-weight-bold" for="name">DXF File {{$i}}:<span class="color">*</span></label>
                        <input class="form-control form-control-sm " readonly
                               value="{{@$order_detail->$column}}">
                    </div>
                @endif
            @endfor
        @endif
    </div>
    <div class="row">
        @if($order_detail->type == 4)
            <div class="col-md-4 col-sm-4 col-xs-4">
                <label class="font-weight-bold" for="name">LENGHT: (mm)<span class="color">*</span></label>
                <input style="width: 100%" class="form-control" type="number" readonly
                       value="{{@$order_detail->lenght}}">
            </div>
            <div class="col-md-4 col-sm-4 col-xs-4">
                <label class="font-weight-bold" for="name">Width: (mm)<span class="color">*</span></label>
                <input style="width: 100%" class="form-control" type="number" readonly
                       value="{{@$order_detail->width}}">
            </div>
            <div class="col-md-4 col-sm-4 col-xs-4">
                <label class="font-weight-bold" for="name">Height: (mm)<span class="color">*</span></label>
                <input style="width: 100%" class="form-control" type="number" readonly
                       value="{{@$order_detail->height}}">
            </div>
        @endif
    </div>
</div>


