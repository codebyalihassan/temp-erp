@extends('voyager::master')

@php  $lfExp=App\Models\GeneralExpense::first(); @endphp
@can('read',$lfExp)

@section('page_header')
    <style>
        .main {
            position: relative;
            max-width: 525px;
            margin: 0 auto;
        }

        .main img {vertical-align: middle;}
        * {
            box-sizing: border-box;
        }
        .main .content {
            position: absolute;
            bottom: 0;
            background: rgb(0, 0, 0); /* Fallback color */
            background: rgba(255, 255, 255, 0.8); /* Black background with 0.5 opacity */
            color: #000000;
            width: 100%;
            padding: 20px;
        }
        .content {
            min-height: 40px;
        }
    </style>
    <h1 class="page-title">
        <i class=""></i> {{ __('voyager::generic.viewing') }}

        <a href="{{URL::previous()}}" class="btn btn-warning customBtn">
            <span class="glyphicon glyphicon-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>


    </h1>

@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-2"></div>
            <div class="col-md-8">

                <div class="panel panel-bordered">
                    @foreach($in as $ins)
                        <p style="font-weight: bold;font-size: xx-large;text-align: center;color: red;line-height: 0;margin-top: 40px;">Total Expense: USD. {{number_format($ins->total_in,2)}}</p>
                    @endforeach
                    <p style="font-weight: bold;font-size: xx-large;text-align: center;color: red;line-height: 0;margin-top: 40px;">Dated: {{date('d-M-Y',strtotime($lfes->created_at))}}</p>
                    <div class="panel-body">

                        <style>
                            .dataTables_wrapper .dataTables_filter input{


                            }
                        </style>

                        <div class="table-responsive">
                            <table id="example" class="table table-hover"  >
                                <thead>
                                <tr>


                                    <th>
                                        Expense Voucher#
                                    </th>
                                    <th>
                                        Expense Date
                                    </th>
                                    <th>
                                        Expense Head
                                    </th>

                                    <th>
                                        Narrations
                                    </th>
                                    <th>
                                        Expense Amount
                                    </th>

                                    <th style="width: 110px">
                                        Supporting Image
                                    </th>


                                    {{--<th class="actions text-right" style="width: 13%;">{{ __('voyager::generic.actions') }}</th>--}}
                                </tr>
                                </thead>
                                <tbody>
                                {{--@if(count($lfe_daywise)>0)--}}

                                @foreach($lfes->expense_detail as $lfe)

                                    <tr id="myTable">
                                        <td>
                                            @php
                                                $id = (int) $lfe->general_expense_id;

                                            @endphp

                                            <h4>GE-{{sprintf('%03d',$id)}}-{{sprintf('%02d',$lfe->id)}}</h4>
                                        </td>



                                        <td>
                                            {{date('m-d-Y',strtotime($lfe->date))}}
                                        </td>
                                        <td>
                                            {{$lfe->expense_name}}
                                        </td>
                                        <td>
                                            {{$lfe->narration}}
                                        </td>
                                        <td>
                                            <p style="font-weight: bold">USD.&nbsp&nbsp{{number_format("$lfe->amount",2)}}</p>
                                        </td>

                                        <td>



                                            <a href="#gardenImage" detail="{{$lfe}}" data-id="{{asset('images/'.$lfe->image)}}" class="openImageDialog thumbnail btn btn-info" style="width: 80%;text-decoration: none;padding: 5px 2px 5px 3px;font-size: 12px;" data-toggle="modal">
                                                View Document
                                            </a>
                                            <div class="modal fade" id="gardenImage" tabindex="-1" role="dialog" aria-labelledby="gardenImageLabel">
                                                <div class="modal-dialog modal-lg" role="document">
                                                    <div class="modal-content" style="width: 70%;height: 500px;margin-left: 16%;">
                                                        <div class="modal-body" style="text-align: -webkit-center;">
                                                            <div class="main">
                                                                <img id="myImage" class="img-responsive lightense" src="" alt="" style="width: auto;height: 387px;">
                                                                {{--                                                                <div id="voucher_detail" style="font-size: 20px;"></div>--}}
{{--                                                                <div class="content" style="font-size: 20px;" id="content">--}}
{{--                                                                </div>--}}
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-danger center-block" data-dismiss="modal">close</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>


                                        </td>



                                        <!--<td class="no-sort no-click text-right" id="bread-actions">-->

                                        <!--    <div class="btn-toolbar">-->
                                    <!--        {{--<button dataid="{{$lfe_daywises->id}}" dataname="{{$lfe_daywises->lfe_narration}}" dataprice="{{$lfe_daywises->lfe_amount}}"  class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}-->
                                    <!--        {{--<i class="voyager-trash"></i> <span>Delete</span>--}}-->
                                    <!--        {{--</button>--}}-->
                                        <!--        <div class="modal fade" id="myModal" role="dialog">-->
                                        <!--            <div class="modal-dialog">-->

                                        <!-- Modal content-->
                                        <!--                <div class="modal-content">-->
                                        <!--                    <div class="modal-header" style="background-color:#FA2A00;color:#fff;">-->
                                        <!--                        <button type="button" class="close" data-dismiss="modal">&times;</button>-->
                                        <!--                        <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete Entry ?<br> <input style="border: none;background: none;color: black" type="text" readonly name="deleteid" id="name">-->
                                        <!--                            USD.  <input style="border: none;background: none;color: black" type="text" readonly name="deleteid" id="price"></h4>-->
                                        <!--                    </div>-->
                                        <!--                    <div class="modal-footer">-->

                                    <!--                        <form action="{{url('admin/liberty-factory-exps/destroy')}}" method="post">-->
                                    <!--                            {{csrf_field()}}-->
                                    <!--                            {{method_field('DELETE')}}-->
                                        <!--                            <input type="hidden" name="deleteid" id="deleteid">-->

                                        <!--                            <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>-->
                                        <!--                            <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>-->

                                        <!--                        </form>-->
                                        <!--                    </div>-->
                                        <!--                </div>-->

                                        <!--            </div>-->
                                        <!--        </div>-->

                                        <!--    </div>-->

                                        <!--</td>-->
                                    </tr>
                                @endforeach
                                {{--@endif--}}
                                </tbody>
                            </table>


                            <div class="modal fade" id="edit" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">×</span></button>
                                            <h4 class="modal-title">Update Entry</h4>
                                        </div>
                                        <div class="modal-body">
                                            <form action="{{url('admin/liberty-factory-exps/update')}}" method="post" enctype="multipart/form-data">
                                                {{csrf_field()}}
                                                {{method_field('put')}}
                                                <input type="hidden" name="lfe_id" id="lfe_id" value="">
                                                <div class="row">
                                                    <div class="col-md-8">
                                                        <div class="form-group">
                                                            <label style="font-weight: bold">Narrations</label>
                                                            <input type="text" class="form-control"  name="lfe_narration" id="narration" >

                                                        </div>
                                                        <div class="form-group">
                                                            <label style="font-weight: bold">Expense Amount</label>
                                                            <input type="text" class="form-control"  name="lfe_amount" id="amount" >
                                                        </div>

                                                    </div>
                                                    <div class="col-md-4">

                                                        <div class="form-group">
                                                            <div style="width: 100%;height: 179px;    padding-top: 12px;">
                                                                <img style="width:100%;height: 150px;border-radius: 5px;" class="img-fluid" id="target1" />
                                                            </div>
                                                            <input style="width: 104%;" type="file" id="select_image1" name="image" onchange="putImage()" />
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>

                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Single delete modal --}}

@stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                var name = $(this).attr('dataname');
                var price = $(this).attr('dataprice');
                $('#name').val(name);
                $('#price').val(price);
                console.log(price);
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})

        window.addEventListener('load', function () {
            var el = document.querySelectorAll('img.lightense');
            Lightense(el);
            $(document).find('.lightense-backdrop').remove()

        }, false);

        $(document).on("click", ".openImageDialog", function () {
            var myImageId = $(this).data('id');
            var details = JSON.parse($(this).attr('detail'));
            console.log(details);
            $('#content').empty();
            $('#content').append(
                '<p><strong>Expense: </strong> '+details.lfe_narration+'</p>' +
                '<p><strong>Amount: </strong> '+details.lfe_amount+'</p>');
            $(".modal-body #myImage").attr("src", myImageId);
        });
    </script>
    <script>
        $('#edit').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget) // Button that triggered the modal
            var narration = button.data('narration') // Extract info from data-* attributes
            var amount = button.data('amount') // Extract info from data-* attributes
            var lfe_id = button.data('lfe_id') // Extract info from data-* attributes
            // console.log(lfe_id);

            var modal = $(this)

            modal.find('.modal-body #narration').val(narration)
            modal.find('.modal-body #amount').val(amount)
            modal.find('.modal-body #lfe_id').val(lfe_id)
        });
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#example').DataTable( {
                // "order": false
                "order": false,
                "pageLength": 50
                // "order": [[ 1, "asc" ]]
            } );
        } );
    </script>

    <script>
        document.querySelector("#today").valueAsDate = new Date();
    </script>
    <script>
        function showImage(src, target) {
            var fr = new FileReader();

            fr.onload = function(){
                target.src = fr.result;
            }
            fr.readAsDataURL(src.files[0]);

        }
        function putImage1() {
            var src = document.getElementById("select_image");
            var target = document.getElementById("target");
            showImage(src, target);
        }
    </script>
    <script>
        function showImage(src, target) {
            var fr = new FileReader();

            fr.onload = function(){
                target.src = fr.result;
            }
            fr.readAsDataURL(src.files[0]);

        }
        function putImage() {
            var src = document.getElementById("select_image1");
            var target = document.getElementById("target1");
            showImage(src, target);
        }
    </script>
@stop

