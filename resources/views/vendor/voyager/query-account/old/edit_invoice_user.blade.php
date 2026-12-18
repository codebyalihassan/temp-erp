@php
    $enable=1;
@endphp
@extends('voyager::master')
@php  $queryaccount=new App\QueryAccount(); @endphp
@can('read',$queryaccount)
    @section('css')
    @stop
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit Invoice # {{$invoice->id}}
        </p>
        @include('vendor.voyager.blinking-alert', ['title' => "Alert!","message" => "This is UnderDevelopment Kindly verify All Changing","color"=>"#ff6b6b"])


    @stop
    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php
            $order_taking=json_decode($invoice->json);
        @endphp
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">

{{--                        {{ csrf_field() }}--}}
{{--                        {{ method_field('put') }}--}}
                        <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">

                            <form action="{{url('admin/user_post_invoice/'.$invoice->id.'/update')}}" id="edit_form" method="POST"
                                  enctype="multipart/form-data">
                                @csrf
                                <h3>Company details</h3>

                                @include('vendor.voyager.us_customer_order_leatest.company_detail')

                                <table class="table table-striped fulltable" id="myTable">
                                    <tbody id="acc_table">
                                    @foreach(($invoice->estimate_detail) as $key11=>$dt)
                                        @php
                                            $order_detail=json_decode($dt->json);
                                        @endphp
                                        @include('vendor.voyager.query-account.module.head_edit')
                                    @endforeach
                                    </tbody>
                                </table>
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary save">{{ "Update" }}</button>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
            <div id="sku" class="hidden">
                @include('vendor.voyager.us_customer_order_leatest.sku')
            </div>
            @stop
            @else
                @include('vendor.voyager.errors.authenticate_error')

            @endcan
            @section('javascript')


                <script>
                    $('#edit_form').submit(function (event) {
                        var checkdata = 0;
                        // alert('ok');
                        event.preventDefault();

                        $('.error').empty();
                        $(".fulltable").find(".count").each(function (index) {
                            $(this).find(".all_finishing").attr('name', 'all_finishing[' + index + '][]');

                            // $(this).find(".first").attr('name', 'first[' + index + '][]');
                            // $(this).find(".gloss").attr('name', 'gloss[' + index + '][]');
                            // $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                            // $(this).find(".cut").attr('name', 'cut[' + index + '][]');
                            // $(this).find(".bossing").attr('name', 'bossing[' + index + '][]');
                            // $(this).find(".pasting").attr('name', 'pasting[' + index + '][]');
                            $(this).find(".label_type").attr('name', 'label_type[' + index + '][]');
                            $(this).find(".no_of_label_per_roll").attr('name', 'no_of_label_per_roll[' + index + '][]');
                            // Mylor
                            // $(this).find(".hanghole_type").attr('name', 'hanghole_type[' + index + '][]');
                            // $(this).find(".hanghole").attr('name', 'hanghole[' + index + '][]');
                            // $(this).find(".tearnotch").attr('name', 'tearnotch[' + index + '][]');
                            $(this).find(".micro").attr('name', 'micro[' + index + '][]');
                            $(this).find(".mil").attr('name', 'mil[' + index + '][]');
                            // $(this).find(".zipper").attr('name', 'zipper[' + index + '][]');
                            $(this).find(".dimensionall").attr('name', 'dimensionall[' + index + '][]');
                            $(this).find(".sku_name").attr('name', 'sku_name[' + index + '][]');
                            $(this).find(".sku_qty1").attr('name', 'sku_qty1[' + index + '][]');
                            $(this).find(".sku_qty2").attr('name', 'sku_qty2[' + index + '][]');
                            $(this).find(".sku_qty3").attr('name', 'sku_qty3[' + index + '][]');
                            $(this).find(".color").attr('name', 'color[' + index + '][]');
                            $(this).find(".core_dia").attr('name', 'core_dia[' + index + '][]');
                            $(this).find(".direction").attr('name', 'direction[' + index + '][]');
                            $(this).find(".barrier_material").attr('name', 'barrier_material[' + index + '][]');
                            $(this).find(".printing_option_check").attr('name', 'printing_option_check[' + index + '][]');
                            $(this).find(".checkbox1").attr('name', 'checkbox' + index);
                        });
                        event.preventDefault();
//
                        if (checkdata == 0) {
                            // alert('congratulation')
                            $(this).unbind('submit').submit();
                        } else {
                            alert('error')
                        }
                    });
                </script>

                <script>
                    $(document).on('keyup', '.no_of_sku', function () {
                        var number = $(this).val();
                        if(number>0) {
                            var count=$(this).closest('tr').find('.countsku').length;

                            if(count>number) {
                                $(this).closest('tr').find('.countsku').remove();
                                var text = $('#sku').html();
                                var x = 1;
                                while (x < number) {
                                    $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td><div class="col-md-6 col-xs-6 col-sm-6"> <input type="text" class="form-control sku_name" name="sku_name[]"  placeholder="Sku Name" > </div><div class="col-md-6 col-xs-6 col-sm-6"> <input type="text"  class="form-control sku_qty1" value="0" placeholder="Tier 1" > </div></td></tr>');
                                    x = x + 1;
                                }
                                var text = $(this).closest('tr').find('.project_name').val();
                                $(this).closest('tr').find('.sku_name').val(text);
                            }else if(count<number){
                                number=number-count;
                                var text = $('#sku').html();
                                var x = 1;
                                while (x < number) {
                                    $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td><div class="col-md-6 col-xs-6 col-sm-6"> <input type="text" class="form-control sku_name" name="sku_name[]"  placeholder="Sku Name" > </div><div class="col-md-6 col-xs-6 col-sm-6"> <input type="text"  class="form-control sku_qty1" value="0" placeholder="Tier 1" > </div></td></tr>');
                                    x = x + 1;
                                }
                                var text = $(this).closest('tr').find('.project_name').val();
                                $(this).closest('tr').find('.sku_name').val(text);
                            }
                        }
                    });
                    $(document).on('keyup', '.sku_qty1', function () {
                        var total=0;
                        var thiss=$(this);
                        thiss.closest('table').find('.sku_qty1').each(function(){
                            total=total+parseInt($(this).val());
                        })
                        console.log(total);

                        thiss.closest('table').find('.total_sku1').val(total);
                    });

                </script>

    @stop
