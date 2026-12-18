@if (!empty($showLinkedQuotes))
    @include('vendor.voyager.us_customer_order_leatest.create.linked-quote-select')
@endif
<div class="main_boxes opacity newOp main" style="display: flex; margin: auto; justify-content: center; gap: 20px;">
{{--    <div class="section1"><img src="/img/box1.png" alt="Boxes" style="width: 100px; height: 110px;">--}}
{{--        <p style="text-align: center;">Boxes</p></div>--}}
{{--    <div class="section2"><img src="/img/box2.png" alt="Mylar Bags" style="width: 100px; height: 110px;">--}}
{{--        <p style="text-align: center;">Mylar Bags</p></div>--}}
{{--    <div class="section3"><img src="/img/box3.png" alt="Labels" style="width: 100px; height: 110px;">--}}
{{--        <p style="text-align: center;">Labels</p></div>--}}
{{--    <div class="section33"><img src="/img/box4.png" alt="Labels" style="width: 100px; height: 110px;">--}}
{{--        <p style="text-align: center;">Rigid Box</p></div>--}}



    @php
    if(@$_REQUEST['id']=="banner"){
            $filetypes = \App\Models\FileType::wherenotin('id',[1,2,3,4,9,7,8])->get();
    }else{
        $filetypes = \App\Models\FileType::wherein('id',[1,2,3,4])->get();
        }
    @endphp
    @foreach($filetypes as $key2 => $imageType)
        <div class="section10{{$key2}}  usorderimg" data-action="{{$key2}}" data-type="{{$imageType->type}}" data-id="{{$imageType->id}}">
            <img src="{{ asset('storage/' . $imageType->image) }}" alt="Labels" style="width: 110px; height: 110px;;border: 1px solid black;border-radius: 10px">
            <p style="text-align: center;font-weight: 900;font-size: 13px;margin-top: 6px;">{{ $imageType->name}}</p>
        </div>
    @endforeach



{{--@if(Auth::user()->hasRole('admin'))--}}
{{--<div class="sinalite"><img src="/img/sinalite.png" alt="Labels" style="width: 160px; height: 170px;">--}}
{{--    <p style="text-align: center;">Sinalite</p></div>--}}
{{--  @endif--}}
</div>
<input type="hidden" value="" required class="type_main" name="type[]">


<div class="main_boxes opacity newOp main2" style="display: flex; margin: auto; justify-content: center; gap: 20px;">

</div>
<div class="main_boxes opacity newOp main3" style="display: flex; margin: auto; justify-content: center; gap: 20px;">

</div>
{{--<div class="error" style="height: 50px;color: red;font-size: 20px">--}}
{{--    <p>error</p>--}}

{{--</div>--}}
{{--@dd('as')--}}
@include('vendor.voyager.us_customer_order_leatest.skumain')
<div class="processing_data_section">


</div>
<style>
label {
    font-size: 17px;
}

</style>
