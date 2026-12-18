@extends('voyager::master')
@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('edit',$customerset)
    @section('css')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <style>
            .color {
                color: red;
            }

            .row > [class*=col-] {
                margin-bottom: 5px;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add Ship TO
        </p>
        <a href="{{url('admin/us-customers')}}" class="btn btn-success">Return Back</a>
        {!! showColorWingTag($customer->company_id) !!}
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        @if(checkUserRoles('developer'))
                        <form role="form" class="form-edit-add" action="{{ url('admin/us-customers/'.$customer->id.'/ship-to-v2') }}"
                              method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                        @else
                        <form role="form" class="form-edit-add" action="{{url('admin/us-customers/'.$customer->id)}}"
                              method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            {{method_field('PUT')}}
                        @endif
                            <div class="panel-body">
                                {{--<div class="alert alert-danger">--}}
                                {{--<ul>--}}
                                {{--<li></li>--}}
                                {{--</ul>--}}
                                {{--</div>--}}
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style="">Customer Info</legend>
                                {{--<div class="row">--}}
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Company Name:</label>
                                            <h4>{{$customer->company_name}}</h4>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Customer Name:</label>
                                            <h4>{{$customer->name}}</h4>

                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Customer Phone#:</label>
                                            <h4>{{$customer->phone_no}}</h4>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Customer Email:</label>
                                            <h4>{{$customer->email}}</h4>

                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <hr>
                                    </div>
                                </div>
                                <legend class="" style="">Contact</legend>

                                <table class="table">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>F Name</th>
                                        <th>L Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Mobile</th>
                                        <th>Zoho Ref ID</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @if($customer->contact_all->count()>0)
                                    @foreach($customer->contact_all as $key=> $contact)
                                        <tr>
                                            <th scope="row">{{$key+1}}</th>
                                            <td>{{$contact->f_name}}</td>
                                            <td>{{$contact->l_name}}</td>
                                            <td>{{$contact->email}}</td>
                                            <td>{{$contact->phone}}</td>
                                            <td>{{$contact->mobile}}</td>
                                            <td>{{$contact->zoho_id}}</td>
                                        </tr>
                                    @endforeach
                                    @endif
                                    </tbody>
                                </table>
                                <div class="row">
                                    <div class="col-md-12">
                                        <hr>
                                    </div>
                                </div>
                                @if(count($customer_ship_to) > 0)
                                    <legend class="" style="">Ship To Info</legend>

                                    <table class="table">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Ship To Name</th>
                                            <th>Ship To Company Name</th>
                                            <th>Ship To Phone#</th>
                                            <th>Ship To Email</th>
                                            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($customer_ship_to as $key=> $ship_to)
                                            <tr>
                                                <th scope="row">{{$key+1}}</th>
                                                <td>{{$ship_to->name}}</td>
                                                <td>{{$ship_to->company_name}}</td>
                                                <td>{{$ship_to->phone_no}}</td>
                                                <td>{{$ship_to->email}}</td>
                                                <td>

                                                    <div class="btn-toolbar">
                                                        @if(Auth::user()->hasRole('sales'))

                                                        @else
                                                            @if(checkUserRoles('developer'))
                                                                <a href='{{ url("admin/us-customers/{$ship_to->id}/ship-to-v2/edit") }}'
                                                                   class="btn btn-info pull-right des"
                                                                   style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>Edit Ship To v2</span>
                                                                </a>
                                                            @else
                                                                <a href='{{url("admin/us-customers/{$ship_to->id}/ship_to_edit")}}'
                                                                   class="btn btn-info pull-right des"
                                                                   style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-eye"></i> <span>Edit Ship To</span>
                                                                </a>
                                                            @endif
                                                        @endif

                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <hr>
                                        </div>
                                    </div>
                                @endif
                                    <legend class="" style="">Ship To Info</legend>


                                <div class="row">
                                    <div class="col-md-12">
                                        <legend class="" style="">Add Ship To Details</legend>
                                    </div>
                                </div>


                                @if(checkUserRoles('developer'))
                                    @include('vendor.voyager.us_customers._add_shipto_fields_v2')
                                @else
                                    @include('vendor.voyager.us_customers._add_shipto_fields')
                                @endif

                            </div><!-- panel-body -->


                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>

                        <iframe id="form_target" name="form_target" style="display:none"></iframe>
                        <form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post"
                              enctype="multipart/form-data" style="width:0;height:0;overflow:hidden">
                            <input name="image" id="upload_file" type="file"
                                   onchange="$('#my_form').submit();this.value='';">
                            <input type="hidden" name="type_slug" id="type_slug" value="">
                            {{ csrf_field() }}
                        </form>

                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade modal-danger" id="confirm_delete_modal">
            <div class="modal-dialog">
                <div class="modal-content">

                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"
                                aria-hidden="true">&times;
                        </button>
                        <h4 class="modal-title"><i
                                class="voyager-warning"></i> {{ __('voyager::generic.are_you_sure') }}</h4>
                    </div>

                    <div class="modal-body">
                        <h4>{{ __('voyager::generic.are_you_sure_delete') }} '<span class="confirm_delete_name"></span>'
                        </h4>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default"
                                data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                        <button type="button" class="btn btn-danger"
                                id="confirm_delete">{{ __('voyager::generic.delete_confirm') }}</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Delete File Modal -->
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        $(document).on('change', 'select[name="country"]', function () {

            var value = $(this).val();
            if (value === 'usa') {
                $('.phone').attr('maxlength', '10');
                $("input[name='zipcode']").attr("maxlength",5)
            } else {
                $('.phone').attr('maxlength', '13');
                $("input[name='zipcode']").attr("maxlength",8)
            }

        })
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });

        function formatPhoneNumber(input) {
            var maxLength = $('.phone').attr('maxlength');
            if (maxLength == 10) {
                var phoneNumber = input.value.replace(/\D/g, '');
                var formattedPhoneNumber = phoneNumber.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
                input.value = formattedPhoneNumber;
            }
        }
    </script>

@stop
