@extends('voyager::master')

@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')

        <style>
          .tablenre{
          width: 100%;
              border-collapse: collapse;
              margin-top: 20px;
              border: 1px solid #ddd;
              border-radius: 5px;
              background-color: transparent;

          }
         td,th{
             border: 1px solid black;
             text-align: center;
          }
         .maintile{
        color: #0a58ca;
             font-weight: 800;
         }
          .mainqty{
        color: red;
             font-weight: 800;
         }
          .mainheading{
              color: black;
              font-weight: 800;
          }
          .mainname{
              color: black;
              font-weight: 800;
          }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-12" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Google Maps User Locations
                    </p>
{{--@dd($users);--}}
                    <!DOCTYPE html>
                    <html>
                    <head>
{{--                        @dd($users);--}}


{{--                        <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCnOWw_TFNGDCKjCZMhJMXfgz93XZGgyGc"></script>--}}

                        <script src="https://maps.googleapis.com/maps/api/js?key="></script>
                        <script>
                            function initialize() {
                                var mapOptions = {
                                    center: { lat: 30.3753, lng: 69.3451 }, // Set your default map center
                                    zoom: 4, // Adjust the zoom level
                                };

                                var map = new google.maps.Map(document.getElementById("map-canvas"), mapOptions);
                                // Loop through the user data and create markers for each user
                                    <?php foreach ($users as $user) { ?>
                                var userLocation = new google.maps.LatLng(<?php echo $user['latitude']; ?>, <?php echo $user['longitude']; ?>);
                                var marker = new google.maps.Marker({
                                    position: userLocation,
                                    map: map,
                                    title: '<?php echo $user['username']; ?>'
                                });
                                <?php } ?>
                            }

                            google.maps.event.addDomListener(window, "load", initialize);
                        </script>
                    </head>
                    <body>
                    <div class="container-fluid">

                        <div class="page-content browse container-fluid">
                            {{--@include('voyager::alerts')--}}
                            <form action="{{url('admin/my-active-users')}}" method="post">
                                @csrf
                            <div class="row">
                    <div class="col-md-3">
                        <label>From Date</label>
                        <input type="date" class="form-control from_date" name="from_date"  value="{{@$from_date}}">
                    </div>
                    <div class="col-md-3">
                        <label>End Date</label>
                        <input type="date" class="form-control end_date" name="end_date" value="{{@$to_date}}">
                    </div>
                    <div class="col-md-3">
                        <label>Type</label>
                        <select  class="form-control" name="ip">
                            <option @if(@$ip==3) selected @endif value="3">All Ip Address</option>
                            <option @if(@$ip==1) selected @endif value="1">Biotech Ip Address</option>
                            <option @if(@$ip==2) selected @endif value="2">Other Ip Address</option>
                        </select>
                    </div>




                    <div class="col-md-1">

                        <button type="submit" class="btn btn-info filter" style="margin-top: 30px">Filter</button>
                    </div>
                            </div>
                            </form>

                        </div>
                    </div>
                    <div id="map-canvas" style="margin-left:10px;width: 100%; height: 400px;"></div>

                    <div class="row" style="margin-top: 20px;">
                        <div class="col-md-12">
                            <h4 class="maintile">
                                Currently Logged-In Sessions
                                <small>({{ isset($activeSessions) ? count($activeSessions) : 0 }})</small>
                            </h4>
                        </div>
                        @forelse(($activeSessions ?? []) as $session)
                            <div class="col-md-3 col-lg-3 col-sm-6">
                                <table class="tablenre">
                                    <thead>
                                    <tr>
                                        <th colspan="5" class="mainname">
                                            Name : {{ $session->username }}
                                            @if(!empty($session->is_current))
                                                <span style="color: green;">(This device)</span>
                                            @endif
                                        </th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname">Email : {{ $session->email ?? 'N/A' }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname">IP Address : {{ $session->ip_address }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname">Last Activity : {{ $session->last_activity_at ?? 'N/A' }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname" style="color: green;">Status : Online</th>
                                    </tr>
                                    </thead>
                                </table>
                            </div>
                        @empty
                            <div class="col-md-12">
                                <p>No active login sessions found.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="row" style="margin-top: 25px;">
                        <div class="col-md-12">
                            <h4 class="maintile">
                                Location Login Sessions
                                <small>({{ count($users) }})</small>
                            </h4>
                        </div>
                        @foreach($users as $user)
                            <div class="col-md-3 col-lg-3 col-sm-6">
                                <table class="tablenre">
                                    <thead>
                                    <tr>
                                        <th colspan="5" class="mainname">Name : {{ $user->username }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname">IP Address : {{ $user->ip_address }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname">Time : {{ date('m-d-Y H:i:s', strtotime($user->created_at)) }}</th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="mainname">
                                            Session :
                                            @if(!empty($user->is_online))
                                                <span style="color: green;">Online</span>
                                            @else
                                                <span style="color: #999;">Offline</span>
                                            @endif
                                            @if(!empty($user->session_status))
                                                / {{ $user->session_status }}
                                            @endif
                                        </th>
                                    </tr>
                                    </thead>
                                </table>
                            </div>
                        @endforeach
                    </div>

                    </body>
                    </html>

{{--                    <a href="{{url('admin/us-customers/create')}}" class="btn btn-success btn-add-new">--}}
{{--                        <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>--}}
{{--                    </a>--}}
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


        </div>
    @stop

    @section('content')


    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif
                <script>

                    $(document).ready(function() {

                        $(document).on('click','.view_item',function (){
                            var id = $(this).attr('customer-id');

                            $.ajax({
                                url: public_var+'/admin/customer-products/'+id,
                                type: 'get',
                                success: function (response){
                                    $('#acc_table tr').remove();
                                    var product_count = response.length
                                    if (product_count>0){
                                        for (var j=0; j<product_count; j++){
                                            $('#acc_table').append('<tr><td>' +
                                                response[j].id +
                                                '</td><td>' +
                                                response[j].item_name +
                                                '</td>' +
                                                '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value='+response[j].id +' > <input type="radio" value='+response[j].id +' style="float:right;" name="parent_item"></div>  </td>' +
                                                '</tr>')
                                        }
                                    }else {
                                        $('#acc_table').append('<tr>' +
                                            '<td>' +
                                            '<h1>No Product Found</h1>' +
                                            '</td>' +

                                            '</tr>')
                                    }

                                }
                            })

                            $('#customerItem').modal('show');
                        })

                        $('.deleteCustom').click(function () {
                            var id = $(this).attr('dataid');
                            $('#deleteid').val(id);
                            $('#myModal').modal('show');
                        });})
                </script>
                <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>

                <script>
                    $(document).ready(function() {
                        $('#example').DataTable( {
                            "order": false,
                            "pageLength": 100
//                "order": [[ 3, "desc" ]]
                        } );
                    } );
                </script>


            @stop
