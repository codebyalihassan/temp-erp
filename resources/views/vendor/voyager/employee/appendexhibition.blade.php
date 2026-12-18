@foreach($exhibition as $key=>$dt)
    {{--                                    @dd($dt)--}}

    @if($dt->total_lead->where('assign_id',$user->id)->count()>0 & ($dt->total_lead->where('assign_id',$user->id)->where('status',2)->count()>0 ||   $dt->total_lead->where('assign_id',$user->id)->where('status',1)->count()>0 ) )
    <div style="margin-bottom: 20px" class="row" >
        <div class="col-md-12">
            <div class="card" style="height:65px;margin-top: -15px;background: #F5F5FA 0% 0% no-repeat padding-box; opacity: 1;">
                <div class="card-header" id="heading{{@$key}}" style="padding-left: 19px">
                    <div class="row">
                        <div class="col-md-6" >
                            <p style="letter-spacing: 0px;color: #000000;opacity: 1;text-transform: uppercase;margin-top: 18px;font-weight: 800" >{{$dt->name}}   ( {{$dt->address}} )</p>
                        </div>
                        <div class="col-md-6" style="display: flex;background: white;height: 64px;border-radius: 15px 0px 0px 15px;">

                            <p style="letter-spacing: 0px; color: #000000; opacity: 1;margin-top: 16px;font-weight: 800;width: 110px">Total: {{$dt->total_lead->count()}}</p>

                            <p style="letter-spacing: 0px; color: #978888; opacity: 1;margin-top: 16px;font-weight: 800;width: 110px">Assign: {{$dt->total_lead->where('assign_id',$user->id)->count()}}</p>

                            <p style="letter-spacing: 0px; color: green; opacity: 0.8;margin-top: 16px;font-weight: 800;width: 110px">Complete: {{$dt->total_lead->where('assign_id',$user->id)->where('status',6)->count()}}</p>

                            <p style=" letter-spacing: 0px; color: #28B7DC; opacity: 1;margin-top: 16px;font-weight: 800;width: 120px">In Process: {{$dt->total_lead->where('assign_id',$user->id)->where('status',2)->count()}}</p>

                            <p style="letter-spacing: 0px; color: #E69B08; opacity: 1;margin-top: 16px;font-weight: 800;width: 80px">Pending: {{$dt->total_lead->where('assign_id',$user->id)->where('status',1)->count()}}</p>

                            <p style="letter-spacing: 0px; color: #FC2222; opacity: 1;margin-top: 16px;font-weight: 800;width: 80px">Close: {{$dt->total_lead->where('assign_id',$user->id)->where('status',3)->count()}}</p>

                            <button class="btn btn-link maincol" data-id="{{$key}}" style="margin-bottom: -10px;float: right;color: black;font-size: 35px;margin-top: -15px;font-weight: 900;" data-toggle="collapse" data-target="#collapse{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                +</button>
                        </div>
                    </div>

                </div>
            </div>

            <div id="collapse{{@$key}}" class="collapse " aria-labelledby="heading{{@$key}}" data-parent="#accordion">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="row" style="margin-top: 0px">
                                <div class="col-md-12" style="margin-top: 0px">

                                    @php
                                        $data = $dt->total_lead->where('assign_id',$user->id)->wherein('status',[1,2,6])
                                    @endphp
                                    @include('voyager::employee.table')
                                </div>
                            </div>


                        </div>
                    </div>

                </div>

            </div>                                    </div>
    </div  >
    @endif
@endforeach
