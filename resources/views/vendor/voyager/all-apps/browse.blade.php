@extends('voyager::master')
@php  $customerset=new App\AllApp(); @endphp
@can('browse',$customerset)

    @section('content')
        <style>
            .dashboard-apps{
                max-width: 1200px;
                margin: 20px auto 0;
            }

            .app-main{
                text-align: center;
                padding: 0 10px;
            }
            .app-main:hover{

               scale: 1.2;
                transition: all 0.2s ease-in-out;
            }

            .app-main .app-title{
                color: black;
                font-weight: 400;
            }
            .app-img{
                width: 70px;
                height: 70px;
                padding: 15px;
                margin: 0 auto 6px;
                border-radius: 10px;
                background-color: white;
            }


            .app-img span{
                font-size: 30px;
            }

            /*.app-img img{*/
            /*    width: 100%;*/
            /*}*/
        </style>
        <div class="page-content browse container-fluid">
            <div class="dashboard-apps">
                <div class="row">
                    @foreach($apps as $app)
                    <a href="{{$app["url"]}}" class="col-md-2 app-main">
                        <div class="app-img">
                            <span class="{{$app["icon"] ?? "voyager-boat"}}"></span>
{{--                            <img src="data:image/png;base64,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" alt="Dracula">--}}
                        </div>
                        <span class="app-title">{{$app["title"]}}</span>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')
    <script>
        // document.addEventListener("click",function (e){
        //     e.preventDefault()
        //     const closestAppMain = e.target.closest(".app-main");
        //     const parentID = closestAppMain.getAttribute("data-id")
        //     console.log(parentID)
        // })
    </script>

@stop
