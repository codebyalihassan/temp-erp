{{--@dd('as')--}}
<div style="width: 100%;background: rgb(234, 234, 234);border: 1px solid grey;border-radius: 5px;height: 150px;margin-top: 20px;">
    <div style="display: flex;">

        <div style="width: 60%">
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
               <span style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Name :</span> {{@$row->name}}
            </h1>
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
                <span style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Email :</span>{{@$row->email}}
            </h1>
{{--            @dd($row->assign_id)--}}
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
                @if(@$row->assign_id==null)
                <span style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Sale Representive : </span>
                Not Assign
                @else
                    <span style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Sale Representive : </span>

                    <span style="color: green;font-weight: 500"> {{(@$row->assign_names->name)}}</span>

                @endif
            </h1>
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
                <span style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Whatsapp No :</span> {{(@$row->whatsApp_no)}}
            </h1>


        </div>
        <div style="width:30%;height: 150px;padding: 5px">
{{--            <img src="{{asset(@$row->front_img_url)}}" style="width: 60%;height: 100%;">--}}
        </div>
        <div style="margin-left: auto;width: 10%;display: flex;flex-direction: column;justify-content: end;align-items: end;margin-right: 20px;">
       <p style="margin-top: -15px;text-decoration: none; font-size: 12px;padding: 4px 7px;margin-left: 4px"><a href='{{url("admin/exhibition-details/{$row->id}")}}' class="btn btn-success">View</a></p>
            @if(@$row->group_id==null && @$row->whatsApp_no!=null)
                @if(Auth::user()->hasRole('manager') || Auth::user()->hasRole('admin'))

                    <p style="margin-top: -15px;text-decoration: none; font-size: 12px;padding: 4px 7px;margin-left: 4px"><a href='{{url("admin/exhibition-details/{$row->id}/edit?group=1")}}' class="btn btn-info">Create Group</a></p>
                @endif

            @endif
        </div>
    </div>

</div>



