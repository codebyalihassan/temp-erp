
<div class="container">
    <h3 style="text-align: center;font-weight: 800">Image Clicked at Exhibition</h3>
    <div class="col-md-6 col-md-offset-3">
    <div id="myCarousel" class="carousel slide" data-ride="carousel" style="height: 250px">
        <!-- Indicators -->
        <ol class="carousel-indicators">
            <li data-target="#myCarousel" data-slide-to="0" class="active"></li>
            <li data-target="#myCarousel" data-slide-to="1"></li>
        </ol>

        <!-- Wrapper for slides -->
        <div class="carousel-inner" style="height: 250px">
            <div class="item active">
                <img src="{{$exhibition->front_img_url}}" alt="Los Angeles" style="width:100%;">
            </div> <div class="item ">
                <img src="{{$exhibition->back_img_url}}" alt="Los Angeles" style="width:100%;">
            </div>
        </div>

        <!-- Left and right controls -->
{{--        <a class="left carousel-control" href="#myCarousel" data-slide="prev">--}}
{{--            <span class="glyphicon glyphicon-chevron-left"></span>--}}
{{--            <span class="sr-only">Previous</span>--}}
{{--        </a>--}}
{{--        <a class="right carousel-control" href="#myCarousel" data-slide="next">--}}
{{--            <span class="glyphicon glyphicon-chevron-right"></span>--}}
{{--            <span class="sr-only">Next</span>--}}
{{--        </a>--}}
    </div>
    </div>
</div>

<div class="col-md-4" style="width: 31%;margin-right: 2%">
<div style="background-color: #F5F5FA;">
    <h3 style="text-align: center;font-weight: 800">Sample to Customer</h3>
</div>
<div style="height: 237px;background-color: white">
    <div id="myCarousel1" class="carousel slide" data-ride="carousel" style="height: 250px">


        <!-- Wrapper for slides -->
        <div class="carousel-inner" style="height: 250px">
            @php
                $pic=json_decode($exhibition->sample_to_customer);
            @endphp
            {{--                                            @dd($pic);--}}
            @if(!empty($pic))

                @foreach($pic as $key=>$dt)

                    <div class="item @if($key==0) active @endif">
                        <img src="{{$dt}}" alt="Los Angeles" style="width:100%;">
                    </div>
                @endforeach
            @else


                <div class="item active">
                    <img src="https://erp.print247.us/storage/no.jpg" alt="Los Angeles" style="width:100%;">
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
<div class="col-md-4" style="width: 31%;margin-right: 2%">
    <div style="background-color: #F5F5FA;">
        <h3 style="text-align: center;font-weight: 800">Sample from Customer</h3>
    </div>
    <div style="height: 237px;background-color: white">
        <div id="myCarousel2" class="carousel slide" data-ride="carousel" style="height: 250px">
            <!-- Indicators -->


            <!-- Wrapper for slides -->
            <div class="carousel-inner" style="height: 250px">
                @php
                    $pic=json_decode($exhibition->sample_from_customer);
                @endphp
                {{--                                            @dd($pic);--}}
                @if(!empty($pic))

                    @foreach($pic as $key=>$dt)

                        <div class="item @if($key==0) active @endif">
                            <img src="{{$dt}}" alt="Los Angeles" style="width:100%;">
                        </div>
                    @endforeach
                @else

                    <div class="item active">
                        <img src="https://erp.print247.us/storage/no.jpg" alt="Los Angeles" style="width:100%;">
                    </div>
                @endif

            </div>

            <!-- Left and right controls -->
                    <a class="left carousel-control" href="#myCarousel2" data-slide="prev">
                        <span class="glyphicon glyphicon-chevron-left"></span>
                        <span class="sr-only">Previous</span>
                    </a>
                    <a class="right carousel-control" href="#myCarousel2" data-slide="next">
                        <span class="glyphicon glyphicon-chevron-right"></span>
                        <span class="sr-only">Next</span>
                    </a>
        </div>
    </div>

</div>
<div class="col-md-4" style="width: 31%;margin-right: 2%">
    <div style="background-color: #F5F5FA;">
        <h3 style="text-align: center;font-weight: 800">Product Interested</h3>
    </div>
    <div style="height: 237px;background-color: white">
        <div id="myCarousel3" class="carousel slide" data-ride="carousel" style="height: 250px">
            <!-- Indicators -->


            <!-- Wrapper for slides -->
            <div class="carousel-inner" style="height: 250px">
                @php
                    $pic=json_decode($exhibition->interested_products);
                @endphp
{{--                @dd($exhibition);--}}
                {{--                                            @dd($pic);--}}
                {{--                                            @dd($pic);--}}
                @if(!empty($pic))

                    @foreach($pic as $key=>$dt)
                        <div class="item @if($key==0) active @endif">
                                <img src="{{asset("storage/".$dt->name)}}" alt="Los Angeles" style="width:100%;">

                        </div>
                    @endforeach
                @else
                        <div class="item active">
                            <img src="https://erp.print247.us/storage/no.jpg" alt="Los Angeles" style="width:100%;">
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


