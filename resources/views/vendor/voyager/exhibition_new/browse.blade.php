@extends('voyager::master')
@section('page_header')
    <style>
        body {
            background-color: #EFEFEF !important;
        }

        .tab-header {
            padding-bottom: 0px;
            display: flex;
            align-items: center;
            width: 100%;
            margin: auto;

        }

        .row > [class*=col-] {
            margin-bottom: 0px !important;
        }

        .page-title {
            color: black;
            /* color: #555; */
            display: inline-block;
            font-size: 18px;
            font-weight: 700;
            height: auto;
            height: 100px;
            line-height: 43px;
            margin-bottom: 0;
            margin-right: 20px;
            margin-top: 3px;
            /* padding-left: 75px; */
            padding-left: 0px !important;
            padding-top: 28px;
            position: relative;
            font-size: 38px;
        }

        .page-title > i {
            font-size: 36px;
            left: 25px;
            margin-right: 10px;
            position: absolute;
            top: 30px;
            display: none;
        }

        .tab-header .col-md-6:nth-child(2) {
            display: flex;
            align-items: center;
        }

        .tab-header .col-md-6:nth-child(2) .search {
            width: 100%;
        }

        .tab-header .col-md-6:nth-child(2) .search input {
            width: 382px;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1px solid black;
        }

        .tab-header .col-md-6:nth-child(2) .bell {
            width: 30%;
            text-align: right;
            padding-right: 32px;
            color: #7FADFC;
        }

        .tab-header .col-md-6:nth-child(2) .add_btn {
            width: 20%;
        }

        .tab-header .col-md-6:nth-child(2) .add_btn a {
            border-radius: 15px;
            background-color: #28B7DC;
        }

        .tab-header + hr {
            border-bottom: 1px solid black;
            margin-top: 0px;
        }

        .voyager-bell:before {
            content: "^";
            font-size: 25px !important;
        }

        .btn {
            -webkit-font-smoothing: subpixel-antialiased;
            border-radius: 3px;
            font-size: 13px;
            line-height: 1.57142857;
            padding: 10px 14px;
            transition: border .2s linear, color .2s linear, width .2s linear, background-color .2s linear;
        }

        .exhibition-tab-parent {
            display: flex;
            justify-content: center;
            color: black;
            text-align: center;
            margin-bottom: 15px;
        }

        .exhibition-tab-parent .col-md-4 {
            border: 1px solid;
            border-radius: 10px;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
        }

        .exhibition-tab {
            width: 30%;
            border-radius: 10px;
            cursor: pointer;
        }

        .exhibition-tab:hover {
            background-color: #F8DA9F;
        }

        .exhibition-tab h4:nth-child(2) {
            margin-bottom: 0px;
        }

        .exhibition-list {
            color: black;
        }

        .exhibition {
            width: 100%;
            border-radius: 20px;
            padding: 10px 20px;
            background-color: white;
        }

        .team-images img {
            width: 42px;
            height: 42px;
            margin-left: -20px;
            border-radius: 100%;
            border: 1px solid black;
        }

        .team-images img:first-child {
            margin-left: 0px;
        }

        .team-images + div {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #44DB9C;
        }

        .team-images + div span {
            font-weight: bold;
            margin-left: 10px;
        }

        .team-images + div input {
            width: 20px;
            height: 30px;
            accent-color: #2da774;;
        }

        .exhibition div:first-child, .exhibition hr + div {
            display: flex;
            justify-content: space-between;
        }

        .exhibition h5:nth-child(2) {
            margin-top: 0px;
        }

        .exhibition h5:first-child {
            font-weight: bold;
        }

        .exhibition-image img {
            width: 100%;
            height: 120px;
        }

        .exhibition hr {
            margin-bottom: 0px;
            border-bottom: 1px solid black;
        }

        .exhibition .view-details {
            text-align: center;
        }

        .exhibition .view-details button {
            width: 70%;
            border-radius: 10px;
            background-color: #EFEFEF;
            color: black;
        }
        .notification_data {
            position: absolute;
            top: 30px;
            left: -40%;
        }

        .wrapper {
            border: 1px solid #D2E0E6;
            max-width: 458px;
            min-height: 300px;
            font-family: 'Lato';
            overflow: visible;
        }

        .wrapper .nav-bar {
            height: 60px;
            border-bottom: 1px solid #D2E0E6;
        }

        .wrapper .nav-bar ul {
            list-style: none;
            padding-left: 10px;
            margin: 0;
            position: relative;
        }

        .wrapper .nav-bar ul li {
            vertical-align: middle;
            display: inline-block;
            padding: 13px 20px;
            border: 0;
            border-left-width: 3px;
            border-style: solid;
            border-image: -webkit-gradient(linear, 0 100%, 0 0, from(#E9F2F7), to(rgba(0, 0, 0, 0))) 1 20%;
            border-image: linear-gradient(to top, #E9F2F7 0%, rgba(0, 0, 0, 0)) 1 20%;
        }

        .wrapper .nav-bar .search-box {
            position: relative;
            display: inline;
        }

        .wrapper .nav-bar .search-box .search-icon {
            position: absolute;
            top: 2px;
            left: 8px;
            font-size: 18px;
            color: #9FB6C3;
        }

        .wrapper .nav-bar .search-box input {
            background: #E9F2F7;
            box-shadow: none;
            border: 0;
            width: 130px;
            padding: 8px 10px 8px 30px;
            border-radius: 30px;
            color: #747F8B;
            font-size: 14px;
            font-weight: bold;
        }

        /* Add styles for other elements as needed */

        /* Animation styles (animations need to be defined separately) */
        .animated {
            animation-duration: 500ms;
            animation-fill-mode: both;
        }

        /* Define your animation keyframes here */

        .fadeInDown {
            animation-name: fadeInDown;
        }
        .animated {
            animation-duration: 500ms;
            animation-fill-mode: both;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translate3d(0, -10%, 0);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .fadeInDown {
            animation-name: fadeInDown;
        }

        @keyframes fadeOutUp {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
                transform: translate3d(0, -10%, 0);
            }
        }

        .fadeOutUp {
            animation-name: fadeOutUp;
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
            }
        }

        .fadeOut {
            animation-name: fadeOut;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .fadeIn {
            animation-name: fadeIn;
        }

        @keyframes zoomIn {
            from {
                opacity: 0;
                transform: scale3d(.3, .3, .3);
            }

            50% {
                opacity: 1;
            }
        }

        .zoomIn {
            animation-name: zoomIn;
        }

        @keyframes zoomOut {
            from {
                opacity: 1;
            }

            50% {
                opacity: 0;
                transform: scale3d(.3, .3, .3);
            }

            to {
                opacity: 0;
            }
        }

        .zoomOut {
            animation-name: zoomOut;
        }


    </style>

    <div class="container">
        <div class="row tab-header">
            <div class="col-md-6 tab-title">
                <p class="page-title">
                    <i class="voyager-people"></i>Exhibitions
                </p>
            </div>
            <div class="col-md-6 tab-title">
                <div class="search">
                    <input type="text" name="query" placeholder="Search">
                </div>
                <div class="bell" style="width: 30%;text-align: right;padding-right: 32px;">
                    <i class="voyager-bell"></i>
                </div>
                <div class="add_btn">
                    <a href="{{url('admin/exhibitions/create')}}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>Add Exhibition</span>
                    </a>
                </div>
            </div>
        </div>
        <hr>

    </div>

@stop

@section('content')
    <div class="page-content browse container">
        <div class="row exhibition-tab-parent">
            <div class="col-md-4">
                <div class="exhibition-tab">
                    <h4>Active</h4>
                    <h4>Total</h4>
                    <p>01</p>
                </div>
                <div class="exhibition-tab">
                    <h4>Past</h4>
                    <h4>Total</h4>
                    <p>20</p>
                </div>
                <div class="exhibition-tab">
                    <h4>Upcoming</h4>
                    <h4>Total</h4>
                    <p>20</p>
                </div>
            </div>
        </div>
        <div class="row exhibition-list">
            <?php $exhibitions = [
                'ASD Market' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2FWhatsApp%20Image%202023-02-11%20at%2011.16.14%20PM.jpegSat%20Feb%2011%202023%2023%3A16%3A24%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=de9eda36-6973-4ff8-a378-0a45019825f1',
                'White Label Expo' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2FWhatsApp%20Image%202023-02-11%20at%2011.12.05%20PM.jpegSat%20Feb%2011%202023%2023%3A12%3A48%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=bddfdd67-1d8a-46c7-8723-49948af0ce1c',
                'CHAMPS SHOW' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2Fchamp%20kratum.pngMon%20Feb%2006%202023%2021%3A25%3A03%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=1f625329-9881-4df3-aa13-5132058f7304',
                'TPE' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2F1673021427Untitled-1-01.jpgWed%20Feb%2022%202023%2023%3A57%3A28%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=23854d53-a675-4f1d-bd63-dad6d75fc51c',
                'ALT PRO EXPO (FT. LAUDERDALE)' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2FWhatsApp%20Image%202023-02-11%20at%2011.22.41%20PM.jpegSat%20Feb%2011%202023%2023%3A22%3A07%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=e91a0fbd-f973-4bc4-b806-7a25d3114a97',
                'ALT PRO EXPO (DALLAS)' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2FWhatsApp%20Image%202023-02-11%20at%2011.27.46%20PM.jpegSat%20Feb%2011%202023%2023%3A29%3A06%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=e0fa162a-63a3-4706-8afe-39b2a9dab3ce',
                'TPE Print247' => 'https://firebasestorage.googleapis.com/v0/b/print247-2826f.appspot.com/o/exhibition%2FFebruary_2023%2FWhatsApp%20Image%202023-02-11%20at%2011.07.31%20PM.jpegTime).jpegWed%20Feb%2022%202023%2023%3A54%3A11%20GMT%2B0500%20(Pakistan%20Standard%20Time)?alt=media&token=2eee6845-0879-4199-b6b8-989f043fe072'
            ];
            $images = ['https://erp.print247.us/storage/users/May2023/ZTWQ8L3Oyq0HV0SKPIyt.jpg', 'https://erp.print247.us/storage/users/July2023/blkVI4BBijL8I44VOhrT.jpg', 'https://erp.print247.us/storage/users/July2023/h3PJPCjWWYWCSPMEghKo.png', 'https://erp.print247.us/storage/users/May2023/1bB5uTw86gJKFZvfzwVm.jpg'];
            ?>
            <?php //$exhibitions = [1,2,3,4,5,6,7,8,9,10,11]; ?>
            @foreach($exhibitions as $key=>$val)
                <div class="col-md-3" style="padding: 15px 10px">
                    <div class="exhibition">
                        <div>
                            <h5>{{$key}}</h5>
                            <h4>...</h4>
                        </div>
                        <h6 style="font-weight: bold; display: flex; gap: 2px;"><i class="voyager-location"></i> (Las Vegas Convention Center)</h6>
                        <div class="exhibition-image">
                            <img src="{{$val}}" alt="">
                        </div>
                        <h5>Team Members 04</h5>
                        <div style="display: flex;justify-content: space-between">
                            <div class="team-images">
                                @foreach($images as $img)
                                    <img src="{{$img}}" alt="">
                                @endforeach
                            </div>
                            <div>
                                <input type="radio" checked><span>Completed</span>
                            </div>
                        </div>
                        <hr>
                        <div>
                            <h6><i class="voyager-calendar"></i> Jan 2021-Dec 2021</h6>
                            <h6>Total Leads: 250</h6>
                        </div>
                        <div class="view-details">
                            <button class="btn btn-primary">View Details</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@stop


