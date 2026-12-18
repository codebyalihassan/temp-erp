@extends('voyager::master')
@php  $access = new App\XmlMachine(); @endphp
@can('browse',$access)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-news"></i>
                    Xml Machines
                </p>
                <a href="{{url('admin/xml-machines/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Add New</span>
                </a>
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
        <style>
            .voyager .side-menu .navbar-header {
                background: {{ config('voyager.primary_color','#22A7F0') }};
                border-color: {{ config('voyager.primary_color','#22A7F0') }};
            }

            .widget .btn-primary {
                border-color: {{ config('voyager.primary_color','#22A7F0') }};
            }

            .widget .btn-primary:focus, .widget .btn-primary:hover, .widget .btn-primary:active, .widget .btn-primary.active, .widget .btn-primary:active:focus {
                background: {{ config('voyager.primary_color','#22A7F0') }};
            }

            .voyager .breadcrumb a {
                color: {{ config('voyager.primary_color','#22A7F0') }};
            }

            .toggle-switch input {
                display: none;
            }

            .toggle-switch {
                cursor: pointer;
            }

            .toggle-switch .slider {
                position: relative;
                display: inline-block;
                width: 60px;
                height: 34px;
                background-color: #ccc;
                border-radius: 34px;
                transition: background-color 0.3s;
            }

            .toggle-switch .slider:before {
                position: absolute;
                content: "";
                height: 26px;
                width: 26px;
                left: 4px;
                bottom: 4px;
                background-color: white;
                border-radius: 50%;
                transition: transform 0.3s;
            }

            .toggle-switch input:checked + .slider {
                background-color: #2196F3;
            }

            .toggle-switch input:checked + .slider:before {
                transform: translateX(26px);
            }

            .toggle-switch input {
                display: none;
            }

            .toggle-switch .slider {
                position: relative;
                display: inline-block;
                width: 40px;
                height: 20px;
                background-color: #ccc;
                border-radius: 20px;
                transition: background-color 0.3s;
            }

            .toggle-switch .slider:before {
                position: absolute;
                content: "";
                height: 16px;
                width: 16px;
                left: 2px;
                bottom: 2px;
                background-color: white;
                border-radius: 50%;
                transition: transform 0.3s;
            }

            .toggle-switch input:checked + .slider {
                background-color: #2196F3;
            }

            .toggle-switch input:checked + .slider:before {
                transform: translateX(20px);
            }
        </style>
    @stop
    @section('content')
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Color</th>
                                    <th>Die Cutting</th>
                                    <th>Die Making</th>
                                    <th>Material</th>
                                    <th>Machine Inflow Name</th>
                                    <th>Country Source</th>
                                    <th>File Type</th>
                                    <th>Locations</th>
                                    <th>Max Color</th>
                                    <th>Status</th>
                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                    @foreach($machines as $machine)
                                        <tr>
                                            <td>{{$machine->name}}</td>
                                            <td>{{$machine->color}}</td>
                                            <td>{{$machine->die_cutting}}</td>
                                            <td>{{$machine->die_making}}</td>
                                            <td>{{$machine->material}}</td>
                                            <td>{{$machine->machine_inflow_name}}</td>
                                            <td>{{$machine->country}}</td>
                                            <td>{{$machine->file_type}}</td>
                                            <td>{{$machine->location_id}}</td>
                                            <td>{{$machine->max_color}}</td>
                                            <td>
                                                <label class="toggle-switch"
                                                           data-id="{{$machine->id}}"
                                                       data-status="{{$machine->status ? 0 : 1}}"
                                                       data-url="{{url("admin/xml-machines/{$machine->id}/update-status")}}"
                                                >
                                                    <input class="toggle-switch-input"
                                                           type="checkbox" {{$machine->status ? "checked" : ""}} >
                                                    <span class="slider"></span>
                                                </label>
                                            </td>
                                            <td style="display: flex;justify-content: end">
                                                <a href="{{url("admin/xml-machines/{$machine->id}/edit")}}"
                                                   title="Edit" class="btn btn-sm btn-primary">
                                                    <i class="voyager-edit"></i> <span
                                                        class="hidden-xs hidden-sm">Edit</span>
                                                </a>
                                                <form onsubmit="return confirm('Are you sure to want to delete this')" action="{{url("admin/xml-machines/{$machine->id}")}}" method="post" >
                                                    @csrf
                                                    @method("DELETE")
                                                    <button type="submit" title="Delete" class="btn btn-sm btn-danger">
                                                        <i class="voyager-trash"></i>
                                                        <span class="hidden-xs hidden-sm">Delete</span>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <form id="updateStatusForm" method="post">
                    @csrf
                    <input type="hidden" name="status" id="status">
                </form>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section("javascript")
    <script>
        $(".table").DataTable()
        const statusForm = document.getElementById("updateStatusForm")
        $(document).on("change",".toggle-switch-input",function(e){
            e.preventDefault()
            const input = e.target
            const prompt = confirm("Are you sure to want to update status?")
            if(prompt){
                const label = input.closest("label")
                statusForm.action = label.getAttribute("data-url")
                statusForm.querySelector("#status").value = label.getAttribute("data-status")
                statusForm.submit()
            }else{
                input.checked = !input.checked
            }
        })
    </script>
    @endsection
