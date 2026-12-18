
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
        width: 31px;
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
        margin-left: 15px;
    }

    .team-images + div input {
        width: 15px;
        height: 20px;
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


@foreach($data as $key=>$val)

{{--    @dd($val)--}}

    <div class="col-md-3" style="padding: 15px 10px;height: 400px">
        <div class="exhibition">
            <div>
                <h5 style="font-size: 12px;text-transform: uppercase">{{$val->name}}</h5>
{{--                <h4>...</h4>--}}
            </div>
            <p style="font-weight: bold;display: flex;gap: 2px;font-size: 10px;text-transform: uppercase;"><i class="voyager-location"></i> ( {{$val->address}} )</p>
            <div class="exhibition-image">
                <img src="{{$val->logo}}" alt="">
            </div>
            <h5>Team Members 04</h5>
            <div style="display: flex;justify-content: space-between">
                <div class="team-images">
                    @foreach($salerep as $dt)
                        <img src="https://erp.print247.us/storage/{{$dt->avatar}}" alt="">
                    @endforeach
                </div>
                <div>
                    <input type="radio" style=" margin-right: -12px; margin-top: 0px; " checked><span >Completed</span>
                </div>
            </div>
            <hr>
            <div>
                <h6 ><i class="voyager-calendar"></i> {{date('d M',strtotime($val->from))}} - {{date('d M',strtotime($val->end))}}</h6>
                <h6 style="font-weight: 800">Total Leads: {{$val->total_lead->count()}}</h6>
            </div>
            <div class="view-details">
                <a href="https://erp.print247.us/admin/all-exhibitions/{{$val->id}}"><button class="btn btn-primary">View Details</button></a>
            </div>
        </div>
    </div>
@endforeach
