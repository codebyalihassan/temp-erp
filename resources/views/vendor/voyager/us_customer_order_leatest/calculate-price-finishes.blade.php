@php
    $color = in_array($singleFinish["name"],$changedFinishes["add"]) ? "green" : (in_array($singleFinish["name"],$changedFinishes["remove"]) ? "red" : "");
    $isChecked = in_array($singleFinish["id"],$selectedFinishesIds);
    $colorStyle = $color != "" ? $color : "blue";
@endphp
<div class="checkBoxes" style="@if($isChild) padding-left: 40px; @endif">
    <div class="singleCheckBox">
        <input type="checkbox" id="{{$singleFinish["id"]}}" @if($isChecked) checked @endif onchange="checkUnCheckInputCheckBox(this)">
        <label for="{{$singleFinish["id"]}}"
               style="@if($color != "" || $isChecked) font-weight: bold; color: {{$colorStyle}}; @endif"
        >{{$singleFinish["name"]}}</label>
    </div>
</div>
