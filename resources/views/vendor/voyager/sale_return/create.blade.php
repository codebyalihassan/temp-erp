@extends('voyager::master')
@php  $customerset=App\Models\UsCustomerOrderImg::first();
 if ($customerset == null){
          $customerset = App\Models\ExpenseHead::first();;
      }
  @endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add New Sale Return
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/sale_return')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">

                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Customer  Name</label>


                                <select class="form-control select2" required name="cname">
                                    <option readonly value="">Select One</option>
                                    @foreach($customer as $cust)
                                        <option value="{{$cust->id}}" >{{$cust->company_name}}</option>
                                    @endforeach
                                </select>

                            </div>
                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Invoice No</label>
                                <select name="inv_no"  class="form-control" required>
                                </select>

                            </div>


                                <div class="form-group  col-md-6 " >
                                    <label class="control-label" >Ammount</label><input  type="number" step="any" class="form-control" name="amount" placeholder="Enter Amount" value="">
                                </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Date</label><input  type="date" class="form-control" name="date"  value="{{date('Y-m-d')}}">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Refrense Number</label><input  type="text" class="form-control" name="ref_no" placeholder="Enter Refrense Number" value="">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" for="name">Attach Proof</label><input  required  type="file" name="img" accept="image/*">
                            </div>


                            </div><!-- panel-body -->
                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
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
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>

    <script>
    </script>
        <script type="text/javascript">
            var public_var='/app-print247/public'
            $(document).ready(function() {
            $('select[name="cname"]').on('change', function() {
                var cid = $(this).val();
                // console.log(cid);
                console.log(cid);

                if(cid) {
                    $.ajax({
                        url: public_var+'/admin/myform/ajax/'+cid,
                        type: "GET",
                        dataType: "json",
                        success:function(data) {


                            $('select[name="inv_no"]').empty();
                            $.each(data, function(key, value) {
                                $('select[name="inv_no"]').append('<option value="'+ value.id +'">'+ value.inv_ref + '        !!   '+ value.heading + '</option>');
                            });


                        }
                    });

                }else{
                    $('select[name="inv_no"]').empty();
                }

            });
        });
    </script>

    </script>
