@extends('voyager::master')
@php  $access=new \App\SaleRepQuote();@endphp
@can('browse',$access)
    @section('page_header')
        <style>
            .dot1 {
                height: 10px;
                width: 10px;
                background-color: #91bb61;
                border-radius: 50%;
                display: inline-block;
            }

            #search-date {
                width: 382px;
                padding: 8px 10px;
                border-radius: 12px;
                border: 1px solid black;
            }

            #search-month {
                width: 382px;
                padding: 8px 10px;
                border-radius: 12px;
                border: 1px solid black;
            }

            .dot2 {
                height: 10px;
                width: 10px;
                background-color: #242424;
                border-radius: 50%;
                display: inline-block;
            }

            .contact-card {
                border: 1px solid #ccc;
                padding: 15px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                background-color: white;
                width: 100%;
                border-radius: 24px;
                height: auto;
            }

            .contact-card img {
                max-width: 100%;
                border-radius: 50%;
            }

            .contact-card h2 {
                margin-top: 10px;
                font-size: 1.5rem;
            }

            .contact-card p {
                margin: 8px 0;
            }

            .contact-card a {
                color: #007bff;
                text-decoration: none;
            }

            .contact-card a:hover {
                text-decoration: underline;
            }

            .container {
                width: 1650px;
            }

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
                display: inline-block;
                font-weight: 700;
                height: 100px;
                line-height: 43px;
                margin-bottom: 0;
                margin-right: 20px;
                margin-top: 3px;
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

            .exhibition-tab-parent .exhibition-tab-inner {
                border: 1px solid;
                border-radius: 10px;
                padding: 15px 25px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .exhibition-tab {
                width: 14.28%;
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


            .dropdown-menu > li > a {
                border-radius: 3px;
                padding: 3px 15px 3px 5px;
                transition: background-color .25s;
            }

            .dropdown-menu {
                width: 100%;
                display: none;
                position: absolute;

                border: 1px solid #ccc;
                padding: 5px;
                border-radius: 12px;
            }

            .status .dropdown .dropdown-menu {
                padding: 0px;
            }

            .status .dropdown .dropdown-menu li a {
                padding: 0px;
            }

            .status .dropdown .dropdown-toggle {
                padding: 5px 8px;
            }

            .dropdown:hover .dropdown-menu {
                display: block;
                background-color: #F1F1F1;

            }

            .dropdown {
                list-style: none;


            }

            .dropdown-menu li {
                list-style: none;

                margin: 0;

            }


            .sale_user .dropdown-menu li a:hover {
                color: white !important;
            }

            .sale_user .dropdown-menu li:hover {
                background-color: #28B7DC;
                border-radius: 12px;
                color: white;

            }

            .dropdown-menu > li:last-child > a {
                margin-bottom: 0px !important;
            }


            .status .dropdown .dropdown-menu {
                min-width: 100px !important;
            }


            .dropdown-menu-icon {
                width: 25px;
                height: 25px;
                margin-right: 10px;
                border-radius: 50%;
            }

            .dropdown span.caret {
                color: black;
            }

            .dropdown span.caret::before {
                color: black;
            }

            .srp .srp-user:nth-child(7) {
                border-right: none;

            }

            .custom-table {
                border-collapse: collapse;
                width: 100%;
                color: black;
                font-weight: bold;
                text-align: center;
                font-size: 12px;
            }

            .custom-table th, .custom-table td {
                border: 1px solid #745d23;
                padding: 3px;
                text-align: left;
                font-weight: bold;
            }

            .user-quote {
                display: flex;
            }

            .user-image {
                width: 50%;
            }

            .quote {
                width: 50%;
            }

            .quote .circle {
                width: 80px;
                height: 80px;
                border: 1px solid;
                border-radius: 50px;
                margin: auto;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .quote .circle .text {
                text-align: center;
                font-weight: bold;
                font-size: 22px;
            }

            .grid-boxes {
                display: grid;
                grid-template-columns: 1fr 1fr 1fr 1fr;
                gap: 20px;
            }

            @media screen and (max-width: 1440px) {
                .grid-boxes {
                    grid-template-columns: 1fr 1fr 1fr;
                }
            }

            @media screen and (max-width: 991px) {
                .grid-boxes {

                    grid-template-columns: 1fr 1fr;
                }
            }

            @media screen and (max-width: 670px) {
                .grid-boxes {

                    grid-template-columns: 1fr;
                }
            }
        </style>

        <div class="container">
            <div class="row tab-header">
                <div class="col-md-3 tab-title">
                    <p class="page-title">
                        <i class="voyager-people"></i>Quote Report
                    </p>
                </div>
                <div class="col-md-4" style="text-align: center;">
                    <h2 style="font-weight: bold;color: black" id="records-date"
                        data-date="{{$date}}">{{$viewDate}}</h2>
                </div>
                <div class="col-md-2" style="display: flex;justify-content: end">
                    <input id="search-month" type="month" max="{{ date('Y-m') }}" min="2023-05" placeholder="Search"
                           value="{{ request()->input('month') }}">
                </div>
                <div class="col-md-3" style="display: flex;justify-content: end">
                    <input id="search-date" type="date" max="{{date("Y-m-d")}}" placeholder="Search"
                           value="{{$date}}">
                </div>
            </div>
            <hr>
        </div>
    @stop
    @section('content')
        <div style="margin-top: 50px"></div>
        <div class="page-content browse container-fluid" id="quote-data">

            @include("vendor.voyager.sale-rep-quotes.quote-data")
        </div>

    @stop
    @section('javascript')
        <script>
            function updateURLParams(key,value)
            {
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.delete('date');
                urlParams.delete('month');
                urlParams.set(key, value);
                const newUrl = window.location.pathname + '?' + urlParams.toString();
                window.history.pushState({}, '', newUrl);
            }

            const searchDate = document.getElementById("search-date")
            const quoteData = document.getElementById("quote-data")
            const searchMonth = document.getElementById("search-month");
            const recordsDate = document.getElementById("records-date")
            searchDate.addEventListener("change", function () {
                const filteredDate = searchDate.value
                const date = formattedDate(filteredDate)
                if (date.indexOf("Sunday") !== -1 ) {
                    toastr.error("Sundays are the OFF days")
                    searchDate.value = recordsDate.getAttribute("data-date")
                } else {
                    const url = `${baseURL}/admin/sale-rep-quotes?date=${filteredDate}&type=ajax`
                    appendQuoteData(url)
                    updateURLParams("date",filteredDate)
                    searchMonth.value = "";
                    recordsDate.textContent = date
                    recordsDate.setAttribute("data-date", filteredDate)
                }
            })


            searchMonth.addEventListener("change", function () {
                const filteredMonth = searchMonth.value;
                const url = `${baseURL}/admin/sale-rep-quotes?month=${filteredMonth}&type=ajax`
                appendQuoteData(url)
                updateURLParams("month",filteredMonth)
                recordsDate.setAttribute("data-date", "")
                searchDate.value = "";
                recordsDate.textContent = formattedDate(filteredMonth, "month")
            })

            function appendQuoteData(url) {
                const xhr = new XMLHttpRequest();
                xhr.open("GET", url, true);
                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4) {
                        if (xhr.status === 200) {
                            quoteData.innerHTML = xhr.response
                        } else {
                            console.error("Error:", xhr.status, xhr.statusText);
                        }
                    }
                };
                xhr.onerror = function (error) {
                    console.error("Network error:", error);
                };
                xhr.send();
            }

            function formattedDate(date, type = "date") {
                const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                const monthsFullName = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                const days = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

                const currentDate = new Date(date);
                const month = type === "date" ? months[currentDate.getMonth()] : monthsFullName[currentDate.getMonth()];
                const dayOfMonth = currentDate.getDate();
                const year = currentDate.getFullYear();
                const dayOfWeek = days[currentDate.getDay()];

                if (type === "date") {
                    return `${month} ${dayOfMonth}, ${year} - ${dayOfWeek}`;
                } else {
                    return `${month} ${year}`;
                }
            }
        </script>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
