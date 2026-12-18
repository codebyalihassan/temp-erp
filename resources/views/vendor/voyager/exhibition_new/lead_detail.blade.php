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
            /*font-size: 18px;*/
            font-weight: 700;
            height: auto;
            /*height: 100px;*/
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
            margin-bottom: 20px;
            margin-top: 20px;
        }

        .exhibition-tab-parent .inner {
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

        #visitor_details{
            display: none;
        }

        #visitor_details .input-f, #visitor_details .contact{
            margin-top: 20px;
        }
        #visitor_details .input-f label{
            padding-left: 7px;
            font-size: 18px;
            color: black;
            font-weight: 600;
        }
        #visitor_details .input-f input{
            width: 90%;
            border-radius: 9px;
            border: none;
            background-color: #e6e6e6;
            color: #000000;
            padding: 7px;
        }

        #visitor_details .contact label{
             font-size: 18px;
             color: black;
             font-weight: 600;
            margin-bottom: 15px;
         }
        #visitor_details .contact-buttons button{
            border: none;
            padding: 6px 15px;
            font-size: 16px;
            font-weight: 400;
            border-radius: 28px;
            box-shadow: -1px 0px 2px 1px rgba(0, 0, 0, 0.1);
        }
        #whatsapp-btn{
            background-color: #4EE36A;
            color: white;
        }
        #email-btn{
            background-color: #4285F4;
            color: white;
            margin: 0px 10px 0px 10px;
        }
        #phone-btn{
            background-color: white;
            color: black;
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
            <div class="col-md-6 inner">
                <div class="exhibition-tab">
                    <h4>Visitor Details</h4>
                </div>
                <div class="exhibition-tab">
                    <h4>Follow Up</h4>
                </div>
                <div class="exhibition-tab">
                    <h4>Sample</h4>
                </div>
            </div>
        </div>
        <div class="row" id="visitor_details">
            <div class="col-md-offset-2 col-md-8" style="background-color: #D5D5D5;text-align: center;border-radius: 10px;padding: 5px 0px;">
                <h3 style="font-weight: bold;color: black;margin: 10px 0px 10px 0px;">Visitor Details</h3>
            </div>
            <div class="col-md-offset-3 col-md-6" style="margin-top: 10px">
                <div class="col-md-6 input-f">
                    <label>Name:</label>
                    <input type="text" name="name" value="John Vastola">
                </div>
                <div class="col-md-6 input-f">
                    <label>Email:</label>
                    <input type="text" name="email" value="jvastola@kreatdaybotanicals.com">
                </div>
                <div class="col-md-6 input-f">
                    <label>Phone Number:</label>
                    <input type="text" name="phone" value="17133204773">
                </div>
                <div class="col-md-6 input-f">
                    <label>Phone Number:</label>
                    <input type="text" name="phone" value="Same as the other">
                </div>
                <div class="col-md-6 input-f">
                    <label>WhatsApp Number:</label>
                    <input type="text" name="whatsapp" value="17133204773">
                </div>
                <div class="col-md-6 input-f">
                    <label>Company:</label>
                    <input type="text" name="company" value="Print247">
                </div>
                <div class="col-md-6 input-f">
                    <label>Company Address:</label>
                    <input type="text" name="company_address" value="--------">
                </div>
                <div class="col-md-6 input-f">
                    <label>Position in Company:</label>
                    <input type="text" name="position_in_company" value="CEO">
                </div>
                <div class="col-md-12 contact">
                    <label>Contact by:</label>
                </div>
                <div class="col-md-12 contact-buttons">
                    <button id="whatsapp-btn">Whatsapp</button>
                    <button id="email-btn">Email</button>
                    <button id="phone-btn">Phone</button>
                </div>
            </div>
        </div>
        <?php echo ?>
        <div class="row" id="follow_up">
            <div class="col-md-10" style="background-color: white;text-align: center;border-radius: 10px;padding: 5px 0px;">
                <h3 style="font-weight: bold;color: black;margin: 10px 0px 10px 0px;">Visitor Details</h3>
            </div>
            <div class="col-md-2" style="margin-top: 10px">
                <div class="col-md-6 input-f">
                    <label>Name:</label>
                    <input type="text" name="name" value="John Vastola">
                </div>
                <div class="col-md-6 input-f">
                    <label>Email:</label>
                    <input type="text" name="email" value="jvastola@kreatdaybotanicals.com">
                </div>
                <div class="col-md-6 input-f">
                    <label>Phone Number:</label>
                    <input type="text" name="phone" value="17133204773">
                </div>
                <div class="col-md-6 input-f">
                    <label>Phone Number:</label>
                    <input type="text" name="phone" value="Same as the other">
                </div>
                <div class="col-md-6 input-f">
                    <label>WhatsApp Number:</label>
                    <input type="text" name="whatsapp" value="17133204773">
                </div>
                <div class="col-md-6 input-f">
                    <label>Company:</label>
                    <input type="text" name="company" value="Print247">
                </div>
                <div class="col-md-6 input-f">
                    <label>Company Address:</label>
                    <input type="text" name="company_address" value="--------">
                </div>
                <div class="col-md-6 input-f">
                    <label>Position in Company:</label>
                    <input type="text" name="position_in_company" value="CEO">
                </div>
                <div class="col-md-12 contact">
                    <label>Contact by:</label>
                </div>
                <div class="col-md-12 contact-buttons">
                    <button id="whatsapp-btn">Whatsapp</button>
                    <button id="email-btn">Email</button>
                    <button id="phone-btn">Phone</button>
                </div>
            </div>
        </div>
    </div>
@stop


