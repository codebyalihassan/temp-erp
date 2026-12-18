<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * {
            margin: 0px;
            padding: 0px;
        }
        .form_data {
            margin: auto;
            height: 100vh;
            align-items: center;
            display: flex;
            flex-direction: column;
        }
        .top_data {
            width: 100%;
        }
        .top_data h1 {
            text-align: center;
            color: #9c8321;
            margin: 0px;
            background-color: #c3cfe6;
            padding: 40px 0px;
            font-size: clamp(25px,2vw,30px);
        }
        .main_images {
            display: grid;
            grid-template-columns: auto auto;
            grid-gap: 70px;
            width: fit-content;
            margin: auto;
            margin-top: 80px !important;
        }
        .main_images img {
            width: 200px;
        }
        .form_main {
            margin-top: 80px !important;
            margin: auto;
            width: fit-content;
        }
        .form_main span {
            font-size: clamp(14px, 2vw, 20px);
        }
        .form_main h2 {
            font-size: clamp(16px, 2vw, 20px);
            margin-bottom: 20px;
        }
        .second_data{
            width: fit-content;
        }
        @media screen and (max-width: 575px) {
            .main_images {
                grid-template-columns: auto;
                margin-top: 40px;
                grid-gap: 15px;
            }
            .form_main {
                margin-top: 40px;
            }
        }
    </style>
</head>
<body class="antialiased bg-gray-200 font-sans">
<div class="bg-gray-200  h-auto">
    <h1
        class="text-[22px] text-center font-bold text-gray-600 py-[20px] bg-gray-300 shadow-lg capitalize"
    >
        {{--        <button><i class="fa fa-angle-double-left"></i>Home</button>--}}
{{--        <a href="/exhibitions"><button class="flex items-center h-[30px] px-[30px] float-left ml-[20px] bg-gray-500 mt-[15px] shadow-lg text-[14px] text-white rounded-md"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3 mr-1.5">--}}
{{--                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />--}}
{{--                </svg>--}}
{{--                Home</button>--}}
{{--        </a>--}}
        <span class="text-capitalize">  {{@$data->head->name}}</span>

    </h1>
</div>
    <div class="second_data w-full m-auto">
        <div class="main_images">
            <img src="{{@$data->image}}" alt="img1" />
            <img src="{{@$data->back_image}}" alt="img2" />
        </div>
        <form>
            <div class="form_main">
                <h2>Person Name: <span>{{$data->name}}</span></h2>
                <h2>Company Name: <span>{{($data->company_name)}}</span></h2>
                <h2>Email: <span>{{$data->email}}</span></h2>
                <h2>Phone: <span>{{($data->phone_number)}}</span></h2>
                <h2>Address: <span>{{($data->business_address)}}</span></h2>
            </div>
        </form>
    </div>
</div>
</body>
</html>
