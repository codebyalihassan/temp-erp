@extends('voyager::master')
@php  $landing=new App\AssignUser(); @endphp
@can('browse',$landing)
    @section('page_header')
        <link rel="stylesheet" href="{{asset('email/style.css')}}">

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>Assign User
                    </p>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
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
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">
                    <div class="panel panel-bordered">
                        <form action="{{ url("admin/assign-users") }}"
                              method="POST">
                            @csrf
                            <div class="panel-body">
                                <div class="form-group  col-md-12 ">
                                    <label class="control-label">Select Parent</label>
                                    <select class="form-control select2" name="parent_id"
                                            onchange="handleChangeParentUser(this)" required>
                                        <option value="">Please Select</option>
                                        @foreach($users as $user)
                                            <option value="{{$user->id}}"
                                                    data-child="{{$user->children->pluck("id")->toJson()}}">{{$user->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group  col-md-12" id="child-box">
                                    <label class="control-label">Select Children</label>
                                    <select class="form-control select2" id="child-users" name="child_users[]" multiple>
                                        <option value="">Please Select</option>
                                        @foreach($saleReps as $id => $name)
                                            <option value="{{$id}}">{{$name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>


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
        const childUsers = document.getElementById("child-users")
        const options = childUsers.querySelectorAll("option")

        function handleChangeParentUser(element) {
            const parentId = element.value
            const selectedOption = element.querySelector(`option[value="${parentId}"]`)
            const children = JSON.parse(selectedOption.getAttribute("data-child")) ?? []
            options.forEach((option) => {
                const value = parseInt(option.value)
                if (children.includes(value)) {
                    option.setAttribute("selected", "selected")
                } else {
                    option.removeAttribute("selected")
                }
            })
            $(childUsers).select2()

        }
    </script>
@stop
