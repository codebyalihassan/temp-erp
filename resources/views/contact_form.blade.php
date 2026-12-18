<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <style>
        body {
            margin: 0px;
            padding: 0px;
        }

        button {
            cursor: pointer
        }

        .main_profile {
            margin: 0px;
            padding: 0px;
            width: 100%;
            height: 100vh;
            max-height: 100%;
            display: flex;
            align-items: top;
            justify-content: center;
        }

        .profile_data {
            /* background-color: red;
            height: 400px;
            width: 400px; */
            padding: 0;
            position: relative;
            width: 500px;
            margin-left: auto;
            margin-right: auto;
            background-color: white;
            box-shadow: rgb(128 128 128 / 35%) 0px 4px 6.84px;
            /* height: 200px; */
            height: fit-content;
        }

        .main_section {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            flex-direction: column;
        }

        .btn_div {
            margin: auto;
            justify-content: center;
            display: flex;
        }

        .btn_div button {
            line-height: 1.43;
            text-align: center;
            background-color: rgb(0, 0, 0);
            outline: none;
            border: none;
            color: white;
            margin: auto;
            width: 65%;
            border-radius: 56px;
            word-break: break-word;
            font-size: 20px;
            font-weight: 600;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            padding: 22px 0px;
            margin: auto;
            margin-bottom: 10px !important;
        }

        .btn_div2 {
            margin: auto;
            justify-content: center;
            display: flex;
        }

        .btn_div2 button {
            width: 250px;
            height: 45px;
            box-shadow: rgb(0 0 0 / 20%) 0px 2px 12px;
            padding: 8px 12px;
            border-radius: 33px;
            text-transform: none;
            font-size: 16px;
            border: none;
            background-color: white;
            margin-bottom: 40px;
        }

        .section_2 {
            width: 100%;
        }

        .section_2 p {
            text-align: center;
            margin: 0px;
        }

        .section_2 .p1 {
            text-align: center;
            line-height: 1.5;
            font-weight: 600;
            font-size: 24px;
            text-align: center;
            display: flex;
            -webkit-box-align: center;
            align-items: center;
            -webkit-box-pack: center;
            justify-content: center;
            /* padding-bottom: 2px; */
        }

        .section_2 .p2 {
            text-align: center;
            color: rgb(0, 0, 0);
            word-break: break-word;
            font-size: 17px;
            font-weight: 600;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            padding-left: 8px;
            padding-right: 8px;
            padding-bottom: 30px;
        }

        .icons_section {
            display: grid;
            justify-content: center;
            grid-template-columns: 1fr 1fr 1fr;
            width: 65%;
            margin: auto;
            padding-top: 20px;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .icons_section2 {
            display: flex;
            justify-content: center;
            grid-template-columns: 1fr 1fr 1fr;
            width: min-content;
            margin: auto;
            padding-top: 8px;
            padding-bottom: 40px;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .icons_img {
            display: flex;
            flex-direction: column;
            margin-top: 8px;
            margin: 8px auto;
            row-gap: 10px;
            /* gap: 10px; */
        }

        .icons_section span {
            text-align: center;
            padding-top: 0px;
            font-size: 13px !important;
        }

        .icons_section2 span {
            text-align: center;
            padding-top: 0px;
            font-size: 13px !important;
        }

        #icons_design1 {
            background-color: #61EF4E;
        }

        #icons_design2 {
            background-color: #1E6EF2;
        }

        #icons_design3 {
            background-color: #00F95F;
        }

        #icons_design4 {
            background-color: white;
        }

        #icons_design5 {
            background-color: white;
        }

        .icons_design {
            box-shadow: rgba(128, 128, 128, 0.35) 0px 4px 5.84px;
            border-radius: 20px;
            background-color: transparent;
        }

        .section_1 {
            width: 100%;
        }

        .section_1 .img_buisness img {
            width: 100%;
        }

        .section_1 .img_buisness {
            width: 100%;
            position: relative;
            margin-bottom: 120px;
        }


        .profile_img {
            height: 168px;
            width: 168px;
            border-radius: 100%;
            border-color: rgb(255, 255, 255);
            border-width: 6px;
            border-style: solid;
            overflow: hidden;
            margin: auto;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            bottom: -100px;
        }

        .btn_div a {
            width: 100%;
        }

        .profile_img img {}

        .icons_design {}

        @media screen and (max-width:769px) {
            .profile_data {
                width: 100% !important;
                /* height: 100%; */
                box-shadow: none !important;
            }
            .icons_section {
                padding-top: 10px !important;
            }
            .icons_section2 {
                padding-bottom: 20px !important;
            }
            .p2 {
                padding-bottom: 15px !important;
            }

            .btn_div button {
                padding: 15px;
                font-size: 15px;
            }
        }

        @media screen and (max-width:400px) {
            .profile_img {
                width: 140px !important;
                height: 140px !important;
            }

            .p1 {
                font-size: 22px !important;
            }

            .p2 {
                font-size: 16px !important;
            }

            .btn_div button {
                padding: 10px;
                font-size: 15px;
            }

            .icons_section img {
                width: 70px !important;
                /* height: 50px; */
            }

            .icons_section2 img {
                width: 70px !important;
                /* height: 50px; */
            }

            .btn_div2 button {
                width: 100%;
                font-size: 15px;
            }
            .img {
                max-height: 150px;
            }
        }
    </style>
</head>

<body>
<div class="main_profile">
    <div class="profile_data">
        <div class="main_section">
            <div class="section_1">
                <div class="img_buisness">
                    <img class="img1" @if($nfcs->background_image)     src="{{asset('/storage/'.$nfcs->background_image)}}"    @else  src="https://erp.print247.us/images/6.png" @endif alt="comapny" />
                    <div class="profile_img">
                        <img class="img2" @if($nfcs->image)     src="{{asset('/storage/'.$nfcs->image)}}"    @else src="https://erp.print247.us/images/download.png" @endif alt="comapny" />
                    </div>
                </div>

            </div>
{{--            @dd($nfcs);--}}
            <div class="section_2">
                <p class="p1">{{$nfcs->first_name}} {{$nfcs->last_name}}</p>
                <p class="p2">{{$nfcs->job_title}}</p>
                <div class="btn_div" ><a style="margin: auto;display: flex;text-decoration:none" href="https://erp.print247.us/api/vfcard_download/{{$nfcs->uid}}"><button>Save Contact</button></a> </div>
                <div class="icons_section">
                    @if($nfcs->phone)

                    <div class="icons_img">
                        <a href="tel:+{{$nfcs->phone}}">
                            <!-- <div class="icons_design" id="icons_design1"> -->
                            <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/103.png" />
                            <!-- </div> -->
                        </a>
                        <span>Phone</span>
                    </div>
                    @endif
                    @if($nfcs->email)

                    <div class="icons_img">
                        <a href="mailto:{{$nfcs->email}}">
                            <!-- <div class="icons_design" id="icons_design2"> -->
                            <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/102.png" />
                            <!-- </div> -->
                        </a>
                        <span>Email</span>
                    </div>
                    @endif
                    @if($nfcs->phone)

                    <div class="icons_img">
                        <a href="https://wa.me/{{$nfcs->phone}}">
                            <!-- <div class="icons_design" id="icons_design3"> -->
                            <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/101.png" />
                            <!-- </div> -->
                        </a>
                        <span>WhatsApp</span>
                    </div>
                    @endif
{{--                </div>--}}
{{--                <div class="icons_section">--}}
                    @if($nfcs->address)
                    <div class="icons_img">
                        @php
        $address = str_replace(" ", "+", $nfcs->address);


                        @endphp


                        <a href="{{$nfcs->address}}">
                            <!-- <div class="icons_design" id="icons_design4"> -->
                            <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/104.png" />
                            <!-- </div> -->
                        </a>
                        <span>Address</span>
                    </div>
                    @endif
                    @if($nfcs->website)

                    <div class="icons_img">
                        <a href="{{$nfcs->website}}">
                            <!-- <div class="icons_design" id="icons_design5"> -->
                            <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/105.png" />
                            <!-- </div> -->
                        </a>
                        <span>Website</span>
                    </div>
                    @endif
                        @if($nfcs->insta_link)

                        <div class="icons_img">
                            <a href="{{$nfcs->insta_link}}">
                                <!-- <div class="icons_design" id="icons_design5"> -->
                                <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/106.png" />
                                <!-- </div> -->
                            </a>
                            <span>Instagram</span>
                        </div>
                        @endif
{{--                    </div>--}}
{{--                    <div class="icons_section2">--}}
                        @if($nfcs->google_review_link)
                        <div class="icons_img">
                            <a href="{{$nfcs->google_review_link}}">
                                <!-- <div class="icons_design" id="icons_design4"> -->
                                <img class="icons_design" style="width: 85px;" src="https://erp.print247.us/images/107.png" />
                                <!-- </div> -->
                            </a>
                            <span style="font-size: 13px">Google Review</span>
                        </div>
                        @endif

                    </div>
{{--                <div class="btn_div2"><a href=""><button>Create your own profile</button></a></div>--}}
            </div>
        </div>
    </div>
</div>
</body>

</html>
