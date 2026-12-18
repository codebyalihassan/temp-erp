@extends('voyager::master')

@php  $queryaccount=new App\RfqReport(); @endphp
@can('browse',$queryaccount)
    @section('page_header')
        <style>
            input[type="date"]{
            width: 220px;
            padding: 10px;
            /*margin-bottom: 20px;*/
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 13px;
            color: #555;}
            @media print {
                #dateFilters{
                    display: none;
                }
            }
        </style>
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-news"></i>
                    Reports
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">

            <div id="dateFilters" class="panel panel-bordered" style="padding: 10px 5px">
                <label style="font-weight: bold" for="startDate">From:</label>
                <input type="date" id="startDate" value="{{request()->from ?? date("Y-m-01")}}" name="startDate" onchange="validateDateRange()">

                <label style="font-weight: bold" for="endDate">To:</label>
                <input type="date" id="endDate" value="{{request()->to ?? date("Y-m-t")}}" name="endDate" onchange="validateDateRange()">

                <span id="errorMessage"
                      style="color: red; display: none; font-weight: bold">End date cannot be earlier than start date.</span>
            </div>
            <div class="page-content browse container-fluid">
                @foreach($results as $result)
                    <div class="row">
                        <div class="col-md-3"></div>
                        <div class="col-md-6">
                            <div class="panel panel-bordered">
                                <div class="panel-header" style="padding-left: 15px"><h3>{{$result["name"]}}</h3></div>
                                <div class="panel-body">
                                    <div class="table-responsive">
                                        @php unset($result["name"]); @endphp
                                        <table class="table table-hover"
                                               style="width: 100% !important;">
                                            <thead>
                                            @foreach($result as $key => $val)
                                                <tr>
                                                    <th>{{$key}}</th>
                                                    <th>{{$val}}</th>
                                                </tr>
                                            @endforeach
                                            </thead>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>

        function validateDateRange() {
            const startDate = document.getElementById("startDate").value;
            const endDate = document.getElementById("endDate").value;
            const errorMessage = document.getElementById("errorMessage");

            if (startDate && endDate && new Date(startDate) > new Date(endDate)) {
                errorMessage.style.display = "inline";
            } else {
                errorMessage.style.display = "none";
                if (startDate !== "" && endDate !== "") {
                    updateUrlWithDateRange(startDate, endDate)
                    location.reload()
                }
            }
        }

        function updateUrlWithDateRange(fromDate, toDate) {
            // Get the current URL
            const currentUrl = new URL(window.location.href);

            // Set or update the 'from' and 'to' parameters
            currentUrl.searchParams.set('from', fromDate);
            currentUrl.searchParams.set('to', toDate);

            // Update the URL without reloading the page
            window.history.replaceState(null, '', currentUrl);

            console.log('Updated URL:', currentUrl.toString());
        }


    </script>

@stop
c
