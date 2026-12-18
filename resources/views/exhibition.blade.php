{{--<!DOCTYPE html>--}}
{{--<html>--}}
{{--  <head>--}}
{{--    <meta charset="UTF-8" />--}}
{{--    <meta name="viewport" content="width=device-width, initial-scale=1.0" />--}}
{{--    <script src="https://cdn.tailwindcss.com"></script>--}}
{{--  </head>--}}
{{--  <style>--}}
{{--      .dot {--}}
{{--          height: 10px;--}}
{{--          width: 10px;--}}
{{--          background-color: rgb(32, 233, 5);--}}
{{--          border-radius: 50%;--}}
{{--          display: inline-block;--}}
{{--      }--}}
{{--  </style>--}}

{{--  <body>--}}
{{--    <div class="bg-[white] h-screen">--}}
{{--      <div class="">--}}
{{--        <div--}}
{{--          class=" bg-[grey] py-5 "--}}
{{--        >--}}
{{--        <h1 class="text-2xl text-center font-bold text-white ">EXHIBITION LIST</h1>--}}

{{--          </div>--}}

{{--        </div>--}}

{{--        <div class="flex flex-col px-[12px] gap-4 mt-[20px] ">--}}

{{--            @foreach($data as $dt)--}}
{{--            <a href="/exhibition_detail/{{$dt->id}}">--}}

{{--                <div class="flex gap-8 items-center p-2 bg-[#a78484] rounded-lg w-full shadow-lg">--}}
{{--                    <div>--}}
{{--                        <div class="flex items-center gap-2">--}}
{{--                            <span class="dot"> </span>--}}
{{--                            <p class="font-semibold text-white">Live</p>--}}
{{--                        </div>--}}
{{--                        <img class="w-[70px] mt-[5px]" src="{{$dt->logo}}" alt="image">--}}
{{--                    </div>--}}
{{--                    <div>--}}
{{--                        <p class="font-bold">{{$dt->name}}</p>--}}
{{--                        <p class="text-[13px] text-[white] ">{{$dt->address}}</p>--}}
{{--                        <p class="text-[12px] text-[white] font-bold">{{date('d M', strtotime($dt->from))}} to {{date('d M', strtotime($dt->end))}}</p>--}}
{{--                    </div>--}}
{{--                </div>--}}

{{--            </a>--}}
{{--            @endforeach--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </body>--}}
{{--</html>--}}
{{--<!DOCTYPE html>--}}
{{--<html>--}}
{{--<head>--}}
{{--    <meta charset="UTF-8" />--}}
{{--    <meta name="viewport" content="width=device-width, initial-scale=1.0" />--}}
{{--    <script src="https://cdn.tailwindcss.com"></script>--}}
{{--</head>--}}
{{--<style>--}}
{{--    .dot {--}}
{{--        height: 10px;--}}
{{--        width: 10px;--}}
{{--        background-color: rgb(32, 233, 5);--}}
{{--        border-radius: 50%;--}}
{{--        display: inline-block;--}}
{{--    }--}}
{{--    .dot2 {--}}
{{--        height: 10px;--}}
{{--        width: 10px;--}}
{{--        background-color: rgb(5, 85, 233);--}}
{{--        border-radius: 50%;--}}
{{--        display: inline-block;--}}
{{--    }--}}
{{--    .dot3 {--}}
{{--        height: 10px;--}}
{{--        width: 10px;--}}
{{--        background-color: rgb(233, 5, 5);--}}
{{--        border-radius: 50%;--}}
{{--        display: inline-block;--}}
{{--    }--}}
{{--</style>--}}

{{--<body>--}}
{{--<body class="antialiased bg-gray-200 font-sans">--}}
{{--<h1--}}
{{--    class="text-[22px] text-center font-bold text-gray-600 py-[20px] shadow-lg"--}}
{{-->--}}
{{--    EXHIBITION LIST--}}
{{--</h1>--}}
{{--<div class="flex flex-col gap-4 min-h-screen mt-[20px]">--}}
{{--    @foreach($data as $dt)--}}
{{--        <a href="/exhibition_detail/{{$dt->id}}">--}}

{{--    <div class="max-w-md md:max-w-2xl px-2 flex justify-center">--}}
{{--        <div class="bg-white shadow-xl rounded-lg overflow-hidden flex">--}}
{{--            <div class="bg-cover bg-bottom :h-auto w-[150px]">--}}
{{--                <img src="{{$dt->logo}}" alt="" />--}}
{{--            </div>--}}
{{--            <div>--}}
{{--                <div class="p-2 md:p-5">--}}
{{--                    <div class="flex justify-between items-center">--}}
{{--                        <p class="font-bold text-[15px]">{{$dt->name}}</p>--}}
{{--                        <div class="flex items-center gap-2">--}}
{{--                            <span class="dot"> </span>--}}
{{--                            <span class="dot2"> </span>--}}
{{--                            <span class="dot3"> </span>--}}
{{--                            <p class="font-bold">live</p>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                    <p class="text-gray-700 text-[13px]">--}}
{{--                        {{$dt->address}}--}}
{{--                    </p>--}}
{{--                </div>--}}
{{--                <div class="p-2 md:p-5 bg-gray-100">--}}
{{--                    <div class="sm:flex sm:justify-between sm:items-center">--}}
{{--                        <p class="text-[12px] text-black font-bold">Date Range: {{date('d M', strtotime($dt->from))}} to {{date('d M', strtotime($dt->end))}}</p>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--    </div>--}}

{{--        </a>--}}
{{--        @endforeach--}}

{{--</div>--}}
{{--</body>--}}
{{--</body>--}}
{{--</html>--}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<style>
    .green {
        height: 10px;
        width: 10px;
        background-color: rgb(32, 233, 5);
        border-radius: 50%;
        display: inline-block;
    }
    .blue {
        height: 10px;
        width: 10px;
        background-color: rgb(5, 85, 233);
        border-radius: 50%;
        display: inline-block;
    }
    .grey {
        height: 10px;
        width: 10px;
        background-color: rgb(80, 80, 80);
        border-radius: 50%;
        display: inline-block;
    }

    .loader {
        position: fixed;
        left: 0px;
        top: 0px;
        width: 100%;
        height: 100%;
        z-index: 9999;
        background: url({{asset('1496.gif')}}) 50% 50% no-repeat rgb(249,249,249);
    }

</style>

<body>
<body class="antialiased bg-gray-200 font-sans">

<div class="loader"></div>

<h1
    class="text-[22px] text-center font-bold text-gray-600 py-[20px] shadow-lg"
>
    EXHIBITION LIST
</h1>
<div class="flex flex-col gap-4 min-h-screen mt-[20px]">


{{--    @dd($data)--}}
        @foreach($data as $dt)
            <a href="/exhibition_detail/{{$dt->id}}">
        <div class=" px-2 flex justify-center ">
            <div class="bg-white shadow-xl rounded-lg overflow-hidden flex w-full">
                <div class="bg-cover bg-bottom :h-auto w-[150px] pl-[20px]">
                    <img src="{{$dt->logo}}" alt="" />
                </div>
                <div class="pl-[20px] w-full">
                    <div class="p-2 md:p-5">
                        <div class="flex justify-between items-center">
                            <p class="font-bold text-[15px]">{{$dt->name}}</p>
                            <div class="flex items-center gap-2">

                                @if(date("Y-m-d") < $dt->from)
                                <span class="blue"> </span>
                                    <p class="font-bold">Up Comming</p>

                                @elseif(date("Y-m-d") >= $dt->from && date("Y-m-d") <= $dt->end )
                                    <span class="green"> </span>
                                    <p class="font-bold">Active</p>
                                @elseif( date("Y-m-d") > $dt->end )

                                    <span class="grey"> </span>
                                    <p class="font-bold">Passed</p>

                                @endif


                            </div>
                        </div>
                        <p class="text-gray-700 text-[13px]">
                                                <p class="text-gray-700 text-[13px]">
                                                    {{$dt->address}}
                                                </p>
                        </p>
                    </div>
                    <div class="p-2 md:p-5 bg-gray-100">
                        <div class="sm:flex sm:justify-between sm:items-center">
                                                    <p class="text-[12px] text-black font-bold">Date Range: {{date('d M', strtotime($dt->from))}} to {{date('d M', strtotime($dt->end))}}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </a>
    @endforeach

</div>
</body>
<script src="https://code.jquery.com/jquery-1.9.1.min.js"></script>
<script>

    $(window).load(function() {
        $(".loader").fadeOut("slow");
    });


</script>



</body>
</html>


