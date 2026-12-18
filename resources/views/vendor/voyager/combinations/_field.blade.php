<div class="panel-body " id="main_body">
    <legend class="" style="">Combination</legend>
    <div class="col-md-6">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Combination#:<span
                    class="color">*</span></label>
            <h4>PL-{{sprintf('%04d',$list_id)}}{{'-'}}{{date('Y-m')}}</h4>

        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Tracking iD:<span
                        class="color">*</span></label>
            <div>
                @php
                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$list_id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                @endphp
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                <select class="form-control select2 customer" required name="customer_id" id="customerId">
                    <option readonly value="">Select One</option>
                    @foreach($customers as $customer)
                        @if(Auth::user()->hasRole('director'))
                            <option
                                    value="{{$customer->id}}"
                                    @if(@$combination->customer_id==$customer->id) selected @endif>{{$customer->company_name}}</option>
                        @else
                            <option
                                    value="{{$customer->id}}"
                                    @if(@$combination->customer_id==$customer->id) selected @endif>{{$customer->company_name}}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-3" style="display: none">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Job Card Type<span
                            class="color">*</span></label>
                <select class="form-control select2" id="jobCardType"  name="job_card_type">
                    <option readonly value="">Select One</option>
                    @foreach(["biotech","other"] as $jobCardType)
                        <option value="{{$jobCardType}}" @if(@$combination->job_card_type == $jobCardType) selected @endif>
                            {{ucfirst($jobCardType)}}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-9">
            <div class="form-group">
                <label class="font-weight-bold" for="name">Us Order ID:<span
                        class="color">*</span></label>

                <select class="form-control select2 order @if(isset($combination)) edit-combination @endif" required name="order_id[]"
                        multiple>
                    <option readonly value="">Select One</option>
                    @if(isset($selected_customer_orders))
                        @foreach($selected_customer_orders as $order)
                            <option value="{{@$order->id}}"
                                    @if(in_array($order->id,json_decode($combination->order_id))) selected @endif>{{@$order->formatted_order_ref}}
                                || {{@$order->job_name}}</option>
                        @endforeach
                    @endif
                </select>
            </div>
        </div>
    </div>

    <table class="table table-striped" id="myTable11">

        <tbody id="acc_table">
        @if(isset($combination))

            @foreach($combination->combination_detail as $combination_key=> $detail)
                <tr class="count" id="count{{$combination_key+1}}">
                    <td>
                        @include("vendor.voyager.combinations.add-new")
                    </td>
                </tr>
            @endforeach
        @else
{{--            @include("vendor.voyager.combinations.add-new",['first'=>true])--}}
        @endif

        </tbody>
    </table>

    <div class="col-md-12">
        <button type="button" id="add-new-comb" class="btn btn-success pull-right">
            Add New Combination
        </button>
    </div>
    <div class="col-md-12">
        <h3>Summary</h3>
        <ul id="order-summary">
        </ul>
    </div>

    <div class="col-md-12">
        <button type="submit" id="save"
                class="btn btn-primary generate save">{{ __('Generate') }}</button>
    </div>
</div>
