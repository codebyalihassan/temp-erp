{{--@dd('as')--}}
<div
    style="width: 100%;background: rgb(234, 234, 234);border: 1px solid grey;border-radius: 5px;height: 200px;margin-top: 20px;">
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
                    <span
                        style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Sale Representive : </span>
                    Not Assign
                @else
                    <span
                        style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Sale Representive : </span>

                    <span style="color: green;font-weight: 500"> {{($row->assign_names->name)}}</span>

                @endif
            </h1>
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
                <span
                    style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Mobile No :</span> {{(@$row->mobile_no)}}
            </h1>
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
                <span
                    style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Status :</span>{{@$row->status_name->name}}
            </h1>
            <h1 style="font-size: 18px;font-weight: 500;margin-top: 10px;text-transform: capitalize;">
                <span
                    style="font-weight: 900;color: black;padding: 10px;font-size: 20px">Last Follow_up :</span>{{@$row->logs->value}}
            </h1>


        </div>
        <div style="width:30%;height: 150px;padding: 5px">
            {{--            <img src="{{asset(@$row->front_img_url)}}" style="width: 60%;height: 100%;">--}}
        </div>
        <div style="padding-bottom:20px;margin-left: auto;width: 10%;display: flex;flex-direction: column;justify-content: end;align-items: end;margin-right: 20px; margin-top: 0px">
            <div style="text-decoration: none; font-size: 12px;padding: 4px 7px;margin-left: 4px">
                <a href='{{url("admin/exhibition-details/{$row->id}")}}' class="btn btn-success btn-sm">View</a></div>
            <div style="margin-bottom:10px;margin-top: -15px;text-decoration: none; font-size: 12px;padding: 4px 7px;margin-left: 4px">
                <button type="button" class="change_status btn btn-info btn-sm" data-id="{{$row->id}}"
                        data-status="{{$row->status}}" data-toggle="modal" data-target="#statusChangeModal">Status
                </button>
            </div>

            @if(@$row->assign_id==null)
                @if(Auth::user()->hasRole('manager') || Auth::user()->hasRole('admin'))
                    <form action="{{url('admin/exhibition-details/'.$row->id)}}" method="POST" enctype="multipart/form-data">

                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        @method('put')
                    <select name="user_id" class="form-control change_status" style="width: 250px;">
                        <option value="">Please Select</option>

                        <option value="11">Logan Blake</option>
                        <option value="12">Sophia Robert</option>
                        <option value="13">Sarah Paul</option>
                        <option value="14">Hazel Iris</option>
                        <option value="15">Emma</option>

                        <option value="38">Emily Smith</option>
                    </select>
                          <center> <button type="submit" class="btn btn-primary save" id="save">Save Representative</button></center>
                    </form>
                    {{--                <p style="margin-top: -15px;text-decoration: none; font-size: 12px;padding: 4px 7px;margin-left: 4px"><a href='{{url("admin/exhibition-details/{$row->id}/edit")}}' class="btn btn-info">Assign</a></p>--}}
                @endif

            @endif
        </div>
    </div>
    {{--            <div style="width: 10%;">--}}
    {{--                <a href='{{url("admin/exhibitions/{@$row->id}/edit")}}' style="position: absolute;  right: 30px; transform: translate(-50%,0%)"><button style="margin-right: 0%;margin-top:100%;background: #337ab7;border-color: #337ab7;color: white;font-weight: 500;box-shadow: none" >--}}
    {{--                        Edit--}}
    {{--                    </button>--}}
    {{--                </a>--}}
    {{--            </div>--}}
</div>



