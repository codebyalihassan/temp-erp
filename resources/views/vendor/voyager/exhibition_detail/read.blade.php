@extends('voyager::master')
@php  $landing=App\ExhibitionDetail::first(); @endphp
@can('read',$landing)
    @section('page_header')
        <h1 class="page-title">
            <i class=""></i> {{ __('voyager::generic.viewing') }}



            {{--<a href="javascript:;" title="{{ __('voyager::generic.delete') }}" class="btn btn-danger customBtn" data-id="" id="">--}}
            {{--<i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">{{ __('voyager::generic.delete') }}</span>--}}
            {{--</a>--}}

            <a href="{{url('admin/exhibition-details')}}" class="btn btn-warning customBtn">
                <span class="voyager-list"></span>&nbsp;
                {{ __('voyager::generic.return_to_list') }}
            </a>
        </h1>
        <style>
            .pointer {
                cursor: pointer;
            }

            .avatar {
                vertical-align: middle;
                width: 50px;
                height: 50px;
                border-radius: 50%;
            }

            .card {
                /*box-shadow: 0 8px 16px 0 rgba(0,0,0,0.2);*/
                box-shadow: 0 8px 16px 0 rgba(0, 0, 0, 0.2);
                transition: 0.3s;
                width: 98%;
                border-radius: 30px;
                margin-left: 20px;


            }

            .card2 {
                /*box-shadow: 0 8px 16px 0 rgba(0,0,0,0.2);*/
                box-shadow: 0 8px 16px 0 rgba(0, 0, 0, 0.2);
                transition: 0.3s;
                width: 98%;
                border-radius: 30px;
                margin-left: 0px;


            }

            .card3 {
                /*box-shadow: 0 8px 16px 0 rgba(0,0,0,0.2);*/
                box-shadow: 0 4px 16px 0 rgba(0, 0, 0, 0.2);
                transition: 0.3s;
                width: 97%;
                border-radius: 20px;
                margin-left: 20px;
                margin-top: 30px;
            }

            .card4 {
                /*box-shadow: 0 8px 16px 0 rgba(0,0,0,0.2);*/
                box-shadow: 0 4px 16px 0 rgba(0, 0, 0, 0.2);
                transition: 0.3s;
                width: 97%;
                border-radius: 20px;
                margin-left: 20px;
                margin-top: 10px;
            }

            .voyager .card {
                box-shadow: 0 8px 16px 0 rgba(0, 0, 0, 0.2);
            }

            /*.card:hover {*/
            /*    box-shadow: 0 8px 16px 0 rgba(0,0,0,0.2);*/

            /*}*/

            img {
                border-radius: 5px 5px 0 0;
            }

            .container {
                padding: 2px 16px;
            }

            .panel-heading {
                margin-top: -18px;
            }

            .chat::-webkit-scrollbar {
                width: 10px;
            }

            /* Track */
            .chat::-webkit-scrollbar-track {
                background: #f1f1f1;
            }

            /* Handle */
            .chat::-webkit-scrollbar-thumb {
                background: linear-gradient(to left, green, blue, orange, red);
            }

            /* Handle on hover */
            .chat::-webkit-scrollbar-thumb:hover {
                background: linear-gradient(to left, green, blue, orange, red);
            }

            .prog_set {
                padding-left: 0px;
                padding-right: 0px;
                padding-top: 1px;
                margin-bottom: 5px;
                margin-top: 4px;
            }

            .progress, .progress > .progress-bar, .progress .progress-bar, .progress > .progress-bar .progress-bar {
                border-radius: 7px;


            }

            #progress0 {
                background-color: #0aacff;
            }
        </style>
    @stop

    @section('content')
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="panel panel-bordered" style="padding-bottom:5px;">
                    <div class="row">

                        <!-- GET THE DISPLAY OPTIONS -->
                        <div class="form-group col-md-12">
                            <div class="card3">
                                <div class="container">
                                    <div class="panel-heading" style="border-bottom:0;">
                                        <center><h2
                                                style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                                Exhibition # {{@$data->head->name}}</h2></center>
                                        <center><h2
                                                style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                                Images</h2></center>
                                    </div>
                                    <div class="panel-body" style="padding-top:0;display: flex">
                                        <div style="border: 1px solid black;width: 50%;height: 250px;display: flex">
                                            @if($data->front_img_url!=null)

                                                <img class="view_image" src="{{$data->front_img_url}}"
                                                     style="display: flex; align-items: center; justify-content: center; margin: auto;"
                                                     height="200px" width="300px">
                                            @else
                                                <img class="view_image" src="https://erp.print247.us/storage/no.jpg"
                                                     style="display: flex; align-items: center; justify-content: center; margin: auto;"
                                                     height="200px" width="300px">
                                            @endif

                                        </div>
                                        <div style="border: 1px solid black; width:50% ;height: 250px; display: flex">
                                            @if($data->back_img_url!=null)

                                                <img class="view_image" src="{{$data->back_img_url}}"
                                                     style="display: flex; align-items: center; justify-content: center; margin: auto;"
                                                     height="200px" width="300px">
                                            @else
                                                <img class="view_image"alt=""  src="https://erp.print247.us/storage/no.jpg"
                                                     style="display: flex; align-items: center; justify-content: center; margin: auto;"
                                                     height="200px" width="300px">
                                            @endif
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group col-md-6">
                            <div class="card" style="height: 400px">
                                <div class="container">
                                    <center><h2
                                            style=" background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                            Visitor Detail</h2></center>
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title"> Name : </h3>
                                        <p class="panel-title " style="line-height: 1">{{$data->name}}</p>

                                    </div>

                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title">Email Address : </h3>
                                        <p class="panel-title " style="line-height: 1">{{$data->email}}</p>

                                    </div>
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title">Mobile Number : </h3>
                                        <p class="panel-title " style="line-height: 1">{{$data->mobile_no}}</p>

                                    </div>
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title">Phone Number : </h3>
                                        <p class="panel-title " style="line-height: 1">{{$data->phone_number}}</p>

                                    </div>
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title">Whatsapp Number : </h3>
                                        <p class="panel-title " style="line-height: 1">{{$data->whatsApp_no}}</p>

                                    </div>
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title">Position in Company : </h3>
                                        @php
                                            $check=json_decode($data->position_in_company);
                                        @endphp
                                        {{--                 @dd($check)--}}
                                        <p class="panel-title " style="line-height: 1">{{$check->key_name}}</p>

                                    </div>

                                    @php
                                        $contact=json_decode($data->contact_by);
                                    @endphp
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title"> Company Address: </h3>
                                        <p class="panel-title " style="line-height: 1">{{$data->company_address}}</p>

                                    </div>
                                    <div class="panel-heading"
                                         style="border-bottom:0;display: flex; align-items: center;">
                                        <h3 class="panel-title">Contact By: </h3>
                                        <p class="panel-title " style="line-height: 1">
                                            @foreach($contact as $as)

                                                {{$as}} ,
                                            @endforeach
                                        </p>

                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <div class="card4">
                                <div class="container" style="width: 100%;height: 400px;overflow-y: scroll">
                                    <div class="panel-heading" style="border-bottom:0;">
                                        <center><h2
                                                style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                                Logs Detail</h2></center>
                                    </div>
                                    <div class="panel-body" style="padding-top:0;">
                                        <table class="table table-striped table-sm table-hover"
                                               style="border-radius: 10px" id="example">
                                            <thead>
                                            <tr>
                                                <th>Sr</th>
                                                <th>User Image</th>
                                                <th>User Name</th>
                                                <th style="width: 70%">Image</th>
                                                <th style="width: 70%">Commment</th>
                                                <th>TimeStamp</th>
                                            </tr>
                                            </thead>
                                            <tbody id="bodyappend">
                                            @if($log)
                                                @foreach($log as $key=>$dt)
                                                    <tr>
                                                        <td>{{$key+1}}</td>
                                                        <td><img class="view_image" src="{{asset('/storage/'.@$dt->name->avatar)}}" width="50px"></td>
                                                        <td>{{@$dt->name->name}}</td>
                                                        <td><img class="view_image" width="50%" src="{{@$dt->image}}"></td>
                                                        <td>{{$dt->value}}</td>
                                                        <td>{{$dt->created_at}}</td>
                                                    </tr>
                                                @endforeach
                                            @endif

                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <div class="card">
                                <div class="container" style="height: 400px">
                                    <center><h2
                                            style=" background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                            Chat Detail</h2></center>
                                    <div style="height: 250px;overflow-y: scroll;" class="chat">
                                        @if($data->notes)
                                            @php
                                                $note=json_decode($data->notes);
                                            @endphp
                                            {{--                                @dd($note)--}}
                                            @foreach($note as $dt)
                                                @if($dt->type=="Text")
                                                    <div
                                                        style="display: flex ; justify-content:space-between; align-items: center; position: relative;margin-top: 7px">


                                                        <div class=""
                                                             style="display: flex; align-items: center; position: relative; padding-right: 43px;">
                                                            <img class="view_image" src="https://erp.print247.us/storage/users/default.png"
                                                                 class="avatar"
                                                                 style="margin-left: 0px;margin-right: 20px">
                                                            <span>{{$dt->value}}</span>
                                                        </div>
                                                        <div
                                                            style="padding-right: 10px; position: absolute; right: 0; bottom: 0;">{{date('m-d-Y H:i:s',strtotime($dt->timeStamp))}}</div>

                                                    </div>
                                                @elseif($dt->type=="voice")

                                                    <div
                                                        style="display: flex ; justify-content:space-between; align-items: center; position: relative;margin-top: 7px">


                                                        <div class=""
                                                             style="display: flex; align-items: center; position: relative; padding-right: 43px;">
                                                            <img src="https://erp.print247.us/storage/users/default.png"
                                                                 class="avatar view_image"
                                                                 style="margin-left: 0px;margin-right: 20px">
                                                            <span>  <audio controls>
                                                    <source src="{{$dt->value}}" type="audio/ogg">
                                                    <source src="{{$dt->value}}" type="audio/mpeg">
                                                </audio></span>
                                                        </div>
                                                        <div
                                                            style="padding-right: 10px; position: absolute; right: 0; bottom: 0;">{{date('m-d-Y H:i:s',strtotime($dt->timeStamp))}}</div>

                                                    </div>
                                                @elseif($dt->type=="image")

                                                    <div
                                                        style="display: flex ; justify-content:space-between; align-items: center; position: relative;margin-top: 7px">


                                                        <div class=""
                                                             style="display: flex; align-items: center; position: relative; padding-right: 43px;">
                                                            <img src="https://erp.print247.us/storage/users/default.png"
                                                                 class="avatar view_image"
                                                                 style="margin-left: 0px;margin-right: 20px">
                                                            <span> <img class="view_image" src="{{$dt->value}}" height="200px" width="220px"></span>
                                                        </div>
                                                        <div
                                                            style="padding-right: 10px; position: absolute; right: 0; bottom: 0;">{{date('m-d-Y H:i:s',strtotime($dt->timeStamp))}}</div>

                                                    </div>
                                                @endif

                                            @endforeach

                                        @endif


                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group col-md-6">
                            <div class="card4">
                                <div class="container" style="width: 100%;height: 400px">
                                    <center><h2
                                            style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                            Customer Follow Up</h2></center>

                                    <form id="log_form" action="/admin/save" method="post">
                                        @csrf
                                        <input type="hidden" value="{{$data->id}}" name="id" id="id">
                                        <label>Folow up</label>
                                        <textarea class="form-control" rows="6" name="data"
                                                  style="margin: 10px;width: 98%" id="data" required></textarea>
                                        <div class="form-group  col-md-6 fire" id="fire" data-dir="exhibition_details">

                                            <label class="control-label" for="name">Image</label>
                                            <div class="progress  col-md-6 prog_set" id="">
                                                <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                                  id='progressBar'></progress>
                                            </div>
                                            <input id="po_attachment" type="file"
                                                   class="form-control firebase-upload-file" accept="image/*" name="">
                                            <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                            <input type="hidden" name="img" id="upic0" class="image-url-input">

                                            {{--                                <div data-field-name="name">--}}
                                            {{--                                    <a href="#" class="voyager-x remove-single-image" style="position:absolute;"></a>--}}
                                            {{--                                    --}}
                                            {{--                                </div>--}}
                                            {{--                                <input type="file" name="img" accept="image/*">--}}


                                        </div>
                                        <center>
                                            <button type="submit" id="save" class="btn btn-success" style="margin-top: 50px">Save</button>
                                        </center>


                                    </form>
                                    {{--@dd($data)--}}
                                    <!-- GET THE DISPLAY OPTIONS -->

                                </div>
                            </div>
                        </div>


                        <div class="form-group col-md-6">
                            <div class="card">
                                <div class="container">
                                    <center><h2
                                            style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                            Sample to Customer</h2></center>
                                    <div id="myCarousel" class="carousel slide" data-ride="carousel">

                                        <div class="carousel-inner">
                                            @php
                                                $pic=json_decode($data->sample_to_customer);
                                            @endphp
                                            {{--                                            @dd($pic);--}}
                                            @if(!empty($pic))

                                                @foreach($pic as $key=>$dt)
                                                    <div class="item @if($key==0) active @endif">
                                                        <img class="view_image" src="{{$dt}}" alt="Los Angeles" style="width:100%;">
                                                    </div>
                                                @endforeach
                                            @else

                                                <div class="item active">
                                                    <img class="view_image" src="https://erp.print247.us/storage/no.jpg"
                                                         style="width:100%;">
                                                </div>
                                            @endif


                                        </div>

                                        <!-- Left and right controls -->
                                        <a class="left carousel-control" href="#myCarousel" data-slide="prev">
                                            <span class="glyphicon glyphicon-chevron-left"></span>
                                            <span class="sr-only">Previous</span>
                                        </a>
                                        <a class="right carousel-control" href="#myCarousel" data-slide="next">
                                            <span class="glyphicon glyphicon-chevron-right"></span>
                                            <span class="sr-only">Next</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <div class="card">
                                <div class="container">
                                    <center><h2
                                            style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                            Sample From Customer</h2></center>
                                    <div id="myCarousel1" class="carousel slide" data-ride="carousel">

                                        <div class="carousel-inner">
                                            @php
                                                $pic=json_decode($data->sample_from_customer);
                                            @endphp
                                            {{--                                            @dd($pic);--}}
                                            @if(!empty($pic))

                                                @foreach($pic as $key=>$dt)
                                                    <div class="item @if($key==0) active @endif">
                                                        <img class="view_image" src="{{$dt}}" alt="Los Angeles" style="width:100%;">
                                                    </div>
                                                @endforeach
                                            @else

                                                <div class="item active">
                                                    <img class="view_image" src="https://erp.print247.us/storage/no.jpg"
                                                         style="width:100%;">
                                                </div>
                                            @endif


                                        </div>

                                        <!-- Left and right controls -->
                                        <a class="left carousel-control" href="#myCarousel1" data-slide="prev">
                                            <span class="glyphicon glyphicon-chevron-left"></span>
                                            <span class="sr-only">Previous</span>
                                        </a>
                                        <a class="right carousel-control" href="#myCarousel1" data-slide="next">
                                            <span class="glyphicon glyphicon-chevron-right"></span>
                                            <span class="sr-only">Next</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group col-md-6">
                            <div class="card">
                                <div class="container">
                                    <center><h2
                                            style="margin-top: 30px;margin-bottom: 22px; background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">
                                            Intrested Products</h2></center>
                                    @php
                                        $other=json_decode($data->product_category);
                                    @endphp
                                    {{--                                    @dd($other[0]->Key_name)--}}

                                    @if($other[0]->Key_name!=null)
                                        <div class="panel-heading"
                                             style="border-bottom:0;display: flex; align-items: center;">
                                            <h3 class="panel-title">Interested Product: </h3>

                                            {{--                 @dd($check)--}}
                                            <p class="panel-title " style="line-height: 1">{{$other[0]->Key_name}}</p>

                                        </div>
                                    @endif
                                    <div id="myCarousel3" class="carousel slide" data-ride="carousel">

                                        <div class="carousel-inner">
                                            @php
                                                $pic=json_decode($data->interested_products);
                                            @endphp
                                            {{--                                            @dd($pic);--}}
                                            @if(!empty($pic))

                                                @foreach($pic as $key=>$dt)
                                                    <div class="item @if($key==0) active @endif">
                                                        <img class="view_image" src="{{asset("storage/".$dt->name)}}" alt="Los Angeles"
                                                             style="width:100%;">
                                                    </div>
                                                @endforeach
                                            @else

                                                <div class="item active">
                                                    <img class="view_image" src="https://erp.print247.us/storage/no.jpg"
                                                         style="width:100%;">
                                                </div>
                                            @endif


                                        </div>

                                        <!-- Left and right controls -->
                                        <a class="left carousel-control" href="#myCarousel3" data-slide="prev">
                                            <span class="glyphicon glyphicon-chevron-left"></span>
                                            <span class="sr-only">Previous</span>
                                        </a>
                                        <a class="right carousel-control" href="#myCarousel3" data-slide="next">
                                            <span class="glyphicon glyphicon-chevron-right"></span>
                                            <span class="sr-only">Next</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>


                        {{--                        @if(count(json_decode($data->product_category)) > 0)--}}
                        {{--                            <div class="panel-heading" style="border-bottom:0;display: flex; align-items: center;">--}}
                        {{--                                <h3 class="panel-title">Last Name : </h3>--}}
                        {{--                                <p class="panel-title " style="line-height: 1">{{json_decode($data->product_category)}}</p>--}}

                        {{--                                            @dd(json_decode($data->product_category))--}}

                        {{--                            </div>--}}

                        {{--@endif--}}

                    </div>
                </div>
                @stop
                @else
                    @include('vendor.voyager.errors.authenticate_error')

                @endcan
                @section('javascript')
                    <script>
                        $(document).on('click', '#save', function (e) {
                            e.preventDefault();
                            var serializedData = $('#log_form').serialize();
                            var data = $('#data').val();
                            if (data != "") {
                                var post = $.ajax({
                                    url: 'https://erp.print247.us/admin/save?id={{$data->id}}&data='+serializedData,
                                    type: 'POST',


                                })
                                post.done(function (data) {
                                    if (data) {
                                        var key = $('#bodyappend tr').length;
                                        var key = key + 1;
                                        $("#bodyappend").prepend('<tr> <td >' + key + '</td> <td ><img class="view_image" src="{{asset('/storage/'.Auth::user()->avatar)}}" width="50px"></td> <td >{{Auth::user()->name}}</td><td><img class="view_image" width="50%" src="'+data.image+'"></td> <td>' + data.value + '</td> <td>' + data.created_at + '</td> </tr>')
                                    }
                                });
                                $('#data').val("");
                            }

                        });

                        $(document).ready(function () {
                            $('.side-body').multilingual();
                        });
                    </script>
                    <script src="{{ voyager_asset('js/multilingual.js') }}"></script>
                    <script type="text/javascript"
                            href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
                    <script>
                        $(document).ready(function () {
                            $('#example').DataTable({
                                // "order": false
                                "order": [[0, "desc"]],
                                "pageLength": 15
                                // "order": [[ 1, "asc" ]]
                            });
                        });
                    </script>
                    <script>

                        function customer_ship_to(Button, Target) {
                            (Button).addEventListener("click", function () {
                                var response = copyToClipboard((Target));
                                if (response == true) {
                                    toastr.success('Copied Successfully')
                                }
                            });
                        }


                        document.getElementById("companyNameButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("companyNameTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });

                        document.getElementById("companyNameButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("companyNameTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("nameButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("nameTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("phoneNoButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("phoneNoTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("emailButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("emailTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("addressButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("addressTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("cityButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("cityTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("stateButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("stateTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("zipcodeButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("zipcodeTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });
                        document.getElementById("websiteButton").addEventListener("click", function () {
                            var response = copyToClipboard(document.getElementById("websiteTarget"));
                            if (response == true) {
                                toastr.success('Copied Successfully')
                            }
                        });

                        function copyToClipboard(elem) {
                            // create hidden text element, if it doesn't already exist
                            var targetId = "_hiddenCopyText_";
                            var isInput = elem.tagName === "INPUT" || elem.tagName === "TEXTAREA";
                            var origSelectionStart, origSelectionEnd;
                            if (isInput) {
                                // can just use the original source element for the selection and copy
                                target = elem;
                                origSelectionStart = elem.selectionStart;
                                origSelectionEnd = elem.selectionEnd;
                            } else {
                                // must use a temporary form element for the selection and copy
                                target = document.getElementById(targetId);
                                if (!target) {
                                    var target = document.createElement("textarea");
                                    target.style.position = "absolute";
                                    target.style.left = "-9999px";
                                    target.style.top = "0";
                                    target.id = targetId;
                                    document.body.appendChild(target);
                                }
                                target.textContent = elem.textContent;
                            }
                            // select the content
                            var currentFocus = document.activeElement;
                            target.focus();
                            target.setSelectionRange(0, target.value.length);

                            // copy the selection
                            var succeed;
                            try {
                                succeed = document.execCommand("copy");
                            } catch (e) {
                                succeed = false;
                            }
                            // restore original focus
                            if (currentFocus && typeof currentFocus.focus === "function") {
                                currentFocus.focus();
                            }

                            if (isInput) {
                                // restore prior selection
                                elem.setSelectionRange(origSelectionStart, origSelectionEnd);
                            } else {
                                // clear temporary content
                                target.textContent = "";
                            }
                            return succeed;
                        }

                        var deleteFormAction;
                        $('.delete').on('click', function (e) {
                            var form = $('#delete_form')[0];

                            if (!deleteFormAction) {
                                // Save form action initial value
                                deleteFormAction = form.action;
                            }

                            form.action = deleteFormAction.match(/\/[0-9]+$/)
                                ? deleteFormAction.replace(/([0-9]+$)/, $(this).data('id'))
                                : deleteFormAction + '/' + $(this).data('id');

                            $('#delete_modal').modal('show');
                        });

                    </script>
    @stop
