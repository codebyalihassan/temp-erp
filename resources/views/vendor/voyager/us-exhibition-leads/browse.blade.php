@extends('voyager::master')

@php  $customerset=App\Models\UsExhibitionLead::first(); @endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    Add Exhibition Leads
                </p>

                <a href="{{url('admin/us-exhibition-leads/'.$exhibition_id.'/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
                <a href="{{url('admin/us-exhibitions')}}" class="btn btn-warning btn-add-new">
                    <i class="voyager-list"></i> <span>{{'Return To Exhibitions'}}</span>
                </a>
                <a href="{{url('admin/us-exhibitions/'.$exhibition_id.'/edit')}}" class="btn btn-info btn-add-new">
                    <i class="voyager-edit"></i> <span>{{'Edit Exhibition'}}</span>
                </a>

            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                <p class="page-title">

                 Exhibition Name:  {{$us_exhibition->name}} &nbsp;&nbsp;||&nbsp;&nbsp; Leads Count: {{$leads_count}}
                </p>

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
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th style="width: 85px;">
                                        Lead No
                                    </th>

                                    <th>
                                        Company Name
                                    </th>

                                    <th>
                                        Contact Person Name
                                    </th>
                                    <th>
                                        Office Number
                                    </th>
                                    <th>
                                       Mobile Number
                                    </th>
                                    <th>
                                       Email
                                    </th>
                                    <th>
                                       Website
                                    </th>

                                    <th>
                                        Priority
                                    </th>

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @if(count($us_exhibition->exhibition_leads)>0)
                                    @foreach($us_exhibition->exhibition_leads as $key=> $lead)
                                        <tr id="myTable">
                                            <td>
                                                <p style="font-weight: bold">{{$lead->id}}</p>
                                            </td>
                                            <td>

                                                {{@$lead->company_name}}
                                            </td>
                                            <td>

                                                {{@$lead->contact_person_name}}
                                            </td>
                                            <td>
                                                {{@$lead->office_number}}
                                            </td>


                                            <td>
                                                <span class="font-weight-bold">{{$lead->mobile_number}}</span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{$lead->email}}</span>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold">{{$lead->website}}</span>
                                            </td>
                                            <td>
                                                @if($lead->priority == 'very_interested')
                                                    <span class="font-weight-bold text-success">{{'Very Interested'}}</span>
                                                @elseif(@$lead->priority == 'moderate')
                                                    <span class="font-weight-bold text-warning">{{'Moderate'}}</span>
                                                @elseif(@$lead->priority == 'rare')
                                                    <span class="font-weight-bold text-danger">{{'Rare'}}</span>
                                                @endif
                                            </td>

                                            <td class="no-sort no-click text-right" id="bread-actions">
{{--                                                <div class="dropdown">--}}
{{--                                                    <button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown">Actions--}}
{{--                                                        <span class="caret"></span></button>--}}
{{--                                                    <ul class="dropdown-menu">--}}
{{--                                                        <li>--}}
                                                            <a href='{{url("admin/us-exhibition-leads/".@$lead->id.'/view')}}' class="btn " style="text-decoration: none;background: darkgray;color: white; font-size: 12px;padding: 5px 7px">
                                                                <i class="voyager-eye"></i> <span>View Lead</span>
                                                            </a>
{{--                                                        </li>--}}
{{--                                                        <li>--}}
{{--                                                            <a href='{{url("admin/us-exhibition-leads/".@$lead->id.'/edit')}}' style="text-decoration: none;background: #97d72f;color: white; font-size: 12px;padding: 5px 7px">--}}
{{--                                                                <i class="voyager-eye"></i> <span>Edit Quoation</span>--}}
{{--                                                            </a>--}}
{{--                                                        </li>--}}

{{--                                                    </ul>--}}
{{--                                                </div>--}}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                                </tbody>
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

@section('javascript')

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
                // "order": [[ 1, "desc" ]],
                "pageLength": 100
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>



@stop
