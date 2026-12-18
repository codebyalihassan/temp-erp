@extends('voyager::master')
@php  $customerset=new App\Pdf(); @endphp
@can('add',$customerset)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            .color {
                color: red;
            }
            table {
                border-collapse: collapse;
            }

            td {
                width: 30px;
                height: 30px;
                text-align: center;
                border: 1px solid black;
            }

            th {
                text-align: center;
            }

            article {
                position: relative;
                width: 140px;
                height: 100px;
                margin: 5px;
                float: left;
                box-sizing: border-box;
            }

            article div {
                width: 100%;
                height: 100%;
                display: flex;
                justify-content: center;
                align-items: center;
                line-height: 25px;
                transition: 0.5s ease;
            }

            article input {
                position: absolute;
                top: 0;
                left: 0;
                width: 140px;
                height: 100px;
                opacity: 0;
                cursor: pointer;
            }

            input[type="checkbox"]:checked ~ div {
                background-color: #dddddd;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Calender
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-bold">Year:<span class="color">*</span></label>
                                    <input type="number" id="year" min="1900" max="2099" value="{{date('Y')}}" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-bold"> Month:<span
                                            class="color">*</span></label>
                                    <select class="form-control select2" id="month" required>
                                        <option value="">Please Select</option>
                                        @foreach($months as $key => $val)
                                            <option value="{{$key}}" @if(date('m') == $key) selected @endif >{{$val}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-1">
                                <div class="form-group">
                                    <label class="font-weight-bold" style="color: transparent"> Generate:</label>
                                    <button type="button" class="btn btn-primary form-control" onclick="generateCalendar()">Generate</button>
                                </div>
                            </div>
                            <form action="{{url('admin/pdfs/calender/store')}}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="col-md-12" id="calendar">
                                </div>
                                <input type="hidden" name="month">
                                <input type="hidden" name="year">
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        async function generateCalendar() {

            var monthSelect = document.getElementById("month");
            var yearInput = document.getElementById("year");

            var month = parseInt(monthSelect.value);
            var year = parseInt(yearInput.value);

            $('input[name="month"]').val(month)
            $('input[name="year"]').val(year)

            $('#calendar').empty();
            var skip_dates = null;
            await  $.ajax({
                url: "/admin/pdfs/get/calender-holiday?month="+month+"&year="+year,
                success: function(result){
                    skip_dates = result;
                }
            });

            var daysInMonth = new Date(year, month, 0).getDate();
            var firstDayIndex = new Date(year, month - 1, 1).getDay();
            var rows = 6;
            if(firstDayIndex < 5 || (firstDayIndex == 5 && daysInMonth < 31)){
                rows = 5;
            }
            if(firstDayIndex == 0 && daysInMonth == 28){
                rows = 4;
            }

            var row = document.createElement("table");
            var date = 1;
            var tBody = '';
            for (var i = 0; i < rows; i++) {
                var row = '<tr>';
                for (var j = 0; j < 7; j++) {
                    var cell = '<td>';

                    if (i === 0 && j < firstDayIndex) {
                        cell = cell+"</td>";
                    } else if (date > daysInMonth) {
                        cell = cell+"</td>";
                    } else {
                        var fullDate = year+'-'+month+'-'+date;
                        var dayOfWeek = new Date(fullDate).getDay();
                        var sundayStyle = '';
                        if(dayOfWeek == 0){
                            sundayStyle = 'style = "cursor: not-allowed;" checked disabled'
                        }else if(skip_dates.includes(date)){
                            sundayStyle = 'checked'
                        }
                        cell = cell+'<article><input type="checkbox" name="dates['+date+']" id="'+date+'" '+sundayStyle+' /><div><span>'+date+'</span></div></article></td>';
                        date++;
                    }
                    row = row+cell;

                }
                tBody = tBody+row+'</tr>';
            }
            var start_html = '<table><thead><tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr></thead><tbody>';
            var end_html = '</tbody></table><input type="submit" class="btn btn-success">';
            var html = start_html+tBody+end_html;
            $('#calendar').append(html);
        }
    </script>
@stop
