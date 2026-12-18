@extends('voyager::master')
@if(!isset($permissionDenied))
    @php  $customerset= new App\TwilioTwimilApp(); @endphp
    @can('browse',$customerset)
        @section('page_header')
            <div class="container-fluid">
                <div class="row" style="padding-bottom: 0;display: flex;align-items: center">
                    <div class="col-md-2" style="margin-bottom: 0">
                        <p class="page-title">
                            <i class="voyager-people"></i>
                            {{isset($messages) ? "Messages" : "Calls"}} Logs
                        </p>

                    </div>
                    <div class="col-md-4" style="padding-top: 20px">
                        <div class="form-group">
                            <label for="year" style="padding-right: 20px;font-size: 20px;font-weight: bolder">Year</label>
                            <select name="year" id="year" class="select2 form-control">
                                <option value="2024">2024</option>
                                <option value="2024">2023</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">

                    </div>
                    <div class="col-md-6" style="margin-bottom: 0px">
                        @if ($message = Session::get('info'))
                            <div class="alert alert-success alert-block" style="opacity: 0.7">
                                <button type="button" class="close" style="right: -19px;top: -16px;"
                                        data-dismiss="alert">×
                                </button>
                                <strong>{{ $message }}</strong>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @stop
        @section('content')
            <div class="page-content browse container-fluid">
                {{--@include('voyager::alerts')--}}
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table id="example" class="table table-hover">
                                        @if(isset($messages))
                                            <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Sale Person</th>
                                                <th>Customer Name</th>
                                                <th>Customer Number</th>
                                                <th>Message</th>
                                                <th>Direction</th>
                                                <th>Time</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($messages as $message)
                                                <tr id="myTable">
                                                    <td>{{$message->id}}</td>
                                                    <td>{{$message->user_name}}</td>
                                                    <td>{{$message->name}}</td>
                                                    <td>+{{$message->customer_number}}</td>
                                                    <td>{{$message->body}}</td>
                                                    <td>{{$message->direction === "inbound" ? "Incoming" : "Outgoing"}}</td>
                                                    <td>{{date('Y-m-d H:i:s',$message->dateSent)}}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        @elseif(isset($calls))
                                            <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Sale Person</th>
                                                <th>Customer Name</th>
                                                <th>Customer Number</th>
                                                <th>Direction</th>
                                                <th>Call</th>
                                                <th>Start Time</th>
                                                <th>End Time</th>
                                                <th>Duration</th>
                                                <th>Status</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($calls as $call)
                                                <tr id="myTable">
                                                    <td>{{$call->id}}</td>
                                                    <td>{{$call->user_name}}</td>
                                                    <td>{{$call->name}}</td>
                                                    <td>+{{$call->customer_number}}</td>
                                                    <td>{{$call->direction === "inbound" ? "Incoming" : "Outgoing"}}</td>
                                                    <td>
                                                        @if(@$call->recording)
                                                            <audio class="audio-player" src="{{$call->recording}}" controls onplay="handlePlay(this)"></audio>
                                                        @endif
                                                    </td>
                                                    <td>{{@$call->start_time ? date('Y-m-d H:i:s',$call->start_time) : ""}}</td>
                                                    <td>{{@$call->end_time ? date('Y-m-d H:i:s',$call->end_time) : ""}}</td>
                                                    <td>{{@$call->duration}} s</td>
                                                    <td>{{$call->status}}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        @endif
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @stop
    @else
        @include('vendor.voyager.errors.authenticate_error')
    @endcan
@else
    @include('vendor.voyager.errors.authenticate_error')
@endif
@section('javascript')
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#example').DataTable({
                "order": false,
                "pageLength": 25
            });
        });
        const url = window.location.href
        const match = url.match(/twilio-twimil-apps\/([^\/]+)/);
        const key = (match && match[1]) ? match[1] : null;
        const year = 2024;
        if(key){
            const xhr = new XMLHttpRequest();
            xhr.open("GET",`http://localhost/erp.print247.us_live/public/admin/twilio-twimil-apps/${key}?year=${year}`,true)
            xhr.setRequestHeader("Content-Type","application/json")
            xhr.onreadystatechange = function (){
                if(xhr.readyState === 4){
                    if(xhr.status === 200){
                        const response = xhr.response
                        console.log(response)
                    }else{
                        console.error(`Error: ${xhr.status}, ${xhr.statusText}`)
                        // toastr.error(`Error: ${xhr.status}, ${xhr.statusText}`)
                    }
                }
            }
            xhr.onerror = function (error){
                console.error("Network error:", error)
            }
            xhr.send();
        }

        const allAudioTags = document.querySelectorAll(".audio-player");
        const handlePlay = (audio) => {
            console.log(audio);
            allAudioTags.forEach(function (audioTag) {
                if (audioTag !== audio) {
                    audioTag.pause()
                }
            })
        }
    </script>
@stop
