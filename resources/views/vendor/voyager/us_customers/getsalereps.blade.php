<div class="container">

    @foreach($sale_reps as $rep)
        <div class="checkbox">
            <label>
                <input type="checkbox" class="sale-rep-checkbox" value="{{@$rep->id}}" @if(@$rep->id==@$current_sale_rep) checked @endif> {{@$rep->name}}
            </label>
        </div>
    @endforeach
    <input type="hidden" id="customer_id" value="{{@$customer_id}}">
    <button class="btn btn-sm btn-info sale-rep-submit" disabled> Submit</button>
</div>

