<div class="row" id="follow_up">
{{--@dd($exhibition->logs)--}}
    <div class="col-md-9" style="background-color: white;border-radius: 20px;padding: 15px;width: 72%;height: 66vh">
        <h3 style="font-weight: bold;color: black;margin: 10px 0px 10px 0px;padding: 13px;">Follow Up</h3>
@php
    $data=\App\Log::where('ref_id',$exhibition->id)->where('status','Assign')->orderBy('id','desc')->pluck('assign_id')->toArray();
$userall=\App\Models\User::whereIn('id',$data)->get();
@endphp
@foreach($userall as $user)
        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
           aria-haspopup="true" aria-expanded="false">
            <img  src="https://erp.print247.us/storage/users/February2023/aLWstuBfFsku7uyvSWiz.jpg" alt="User Icon" class="dropdown-menu-icon">
          {{$user->name}}
        </a>
        @endforeach
        <hr style="background-color: black">
        <div style="height: 40vh;overflow-y: scroll;padding: 10px" class="chat mainchat">
{{--@dd($exhibition->all_logs)--}}
            @foreach($exhibition->all_logs as $keycheck=>$check)
{{--                @dd($check)--}}
            <div class="chat1" style="@if($keycheck==0) margin-top: 0px @else margin-top: 45px @endif">
                <div style="text-align: center">{{date('M d,Y',strtotime(@$check->created_at))}}</div>
                <div style="justify-content:space-between; align-items: center; position: relative;margin-top: 7px">
                    <div class="" style="display: flex; align-items: center; position: relative; padding-right: 43px;">
                        <img class="view_image" src="https://erp.print247.us/storage/users/default.png" class="avatar" style="margin-left: 0px;margin-right: 20px;    vertical-align: middle !important; width: 50px !important; height: 50px !important; border-radius: 50% !important;">
                        <span style=" font-weight: 900; color: black; font-size: 20px; margin-top: -10px; margin-left: -6px; ">{{@$check->name->name}}</span>
                    </div>
                    <span style="color: black !important;font-size: 17px;margin-top: -8px;margin-left: 61px;position: absolute;font-weight: 500;background: #ECEBEB;padding: 11px;border-radius: 16px;">{{@$check->value}}</span>

                </div>
            </div>
            @endforeach



        </div>

        <form id="log_form" action="#" method="post">
            @csrf
            <input type="hidden" value="{{$exhibition->id}}" name="id" id="id">
            <div style="display: flex;height: 60px;"><input required placeholder="Type your Massage" id="data" name="data" type="text" style="justify-content: center;width: 100%;height: 40px;margin-top:20px;border-radius: 10px;margin-right: 5px">
                {{--                     .--}}
                <button type="submit" style=" background: transparent; border: 0px; margin-top: 5px; "  class="savedata" ><img src="https://erp.print247.us/images/send.png"></button>

            </div>
        </form>



    </div>
    <div class="col-md-3" style="background-color: white;border-radius: 20px;padding: 15px;width: 27%;margin-left: 1%;height: 66vh">
        <h3 style="font-weight: bold;color: black;margin: 10px 0px 10px 0px;">Notes</h3>
        <div style="height: 56vh;overflow-y: scroll;padding: 10px" class="notes">
            <div style=" background-color: #28B7DC; color: white; padding: 13px; border-radius: 12px; ">
                <span>change email address to jhon@kreatdaybotanicals.com and contact him via email.</span>
                <p>______________________________________</p>
                <p style=" text-align: center; margin: -7px; ">03:29 June 28,2023</p>

            </div>
            <div style="margin-top: 8px; background-color: #EEA841; color: white; padding: 13px; border-radius: 12px; ">
                <p style=" text-align: center; margin: -7px; ">New Sample from customer</p>
                <p style="height: 50px">.</p>

                <p>______________________________________</p>
                <p style=" text-align: center; margin: -7px; ">03:29 June 28,2023</p>
            </div>
            <div style="margin-top: 8px; background-color: #F887E5; color: white; padding: 13px; border-radius: 12px; ">
                <p style=" text-align: center; margin: -7px; ">New Sample from customer</p>
                <p style="height: 50px">.</p>

                <p>______________________________________</p>
                <p style=" text-align: center; margin: -7px; ">03:29 June 28,2023</p>
            </div>
        </div>
    </div>


</div>
