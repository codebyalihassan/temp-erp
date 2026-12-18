@php
    $enable=0;
@endphp
@extends('voyager::master')
@php  $queryaccount=new App\PendingForApproval(); @endphp
@can('read',$queryaccount)

    @section('css')
        <style>
            /* Style the tooltip */
            .form-control[title]::after {
                content: attr(title);
                background-color: #333;
                color: #fff;
                padding: 5px;
                border-radius: 5px;
                position: absolute;
                z-index: 1;
                bottom: 100%;
                left: 50%;
                transform: translateX(-50%);
                visibility: hidden;
                opacity: 0;
                transition: opacity 0.3s, visibility 0.3s;
            }

            /* Show the tooltip on hover */
            .form-control[title]:hover::after {
                visibility: visible;
                font-size: 20px;
                opacity: 1;
            }
        </style>

    @stop
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit Invoice # {{$invoice->id}}
        </p>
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
                    <div class="panel panel-borde#ff9a9a">

{{--                        {{ csrf_field() }}--}}
{{--                        {{ method_field('put') }}--}}
                        <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">

                            <form action="{{url('admin/pending-for-approval/'.$invoice->id)}}" id="edit_form" method="POST"
                                  enctype="multipart/form-data">
                                @csrf
                                @method('put')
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
                                @php
                                    $alldetailid=$invoice->estimate_detail->pluck('id')->toArray();
                    //                $alldetailid=json_encode($alldetailid);
                    /*                $backupdetail=json_encode($backupdetail)*/

                                $qtyedit=0;
                                foreach($backupdetail as $checkqty){
                                    if(@$checkqty['no_of_qty'] || @$checkqty['unit_quantity'] || @$checkqty['board_id'] || @$checkqty['dimension']){
                                        $qtyedit=1;
                                    }
                                }
                                if(Auth::user()->hasRole('admin')){
                                    $qtyedit=0;
                                }

                                @endphp
                                <input type="text" style="display: none" name="checkqty" value="{{$qtyedit}}" >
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


{{--            @dd($backupdetail,$invoice->estimate_detail->pluck('id')->toArray(),'asd')--}}



            @section('javascript')

                <script>
                    var detailid = <?php echo json_encode($alldetailid); ?>;
                    var backupdetail = <?php echo json_encode($backupdetail); ?>;
                    console.log(backupdetail);
                    detailid.forEach(function(key) {
                        let backupdetailoo = key;
                        let typeall = ['.gloss', '.extra_finishes', '.first', '.pasting','.bossing','.cut'];
                        let name = ['glass', 'extra_finishes', 'first', 'pasting','bossing','cut'];
                        typeall.forEach(function (type, indextype) {
                            console.log(typeall[indextype]);

                            let tr = $('tr[data-id="' + backupdetailoo + '"]').find(typeall[indextype]);
                            console.log(tr);
                            tr.each(function (index) {
                                var text = $(this).val();
                                console.log(text);
                                var typename = name[indextype];
                                console.log(typename)
                                // Changed from .val() to .text() assuming it's a text content
                                var data = backupdetail[backupdetailoo][typename];
                                console.log(data)
                                if(data) {
                                    if (data['new_data']) {
                                        var datacheck = $.map(data['new_data'], function (value) {
                                            return value;
                                        });
                                        let check = $.inArray(text, datacheck);
                                        console.log(check);
                                        if (check !== -1) {

                                            console.log('Match ' + text);
                                            $(this).closest('label').css('color', 'green'); // Apply green color
                                        }
                                    }
                                    if (data['old_data']) {
                                        var datacheck = $.map(data['old_data'], function (value) {
                                            return value;
                                        });
                                        let check2 = $.inArray(text, datacheck);

                                        if (check2 !== -1) {
                                            console.log('Match ' + text);
                                            $(this).closest('label').css('color', '#ff9a9a'); // Apply green color
                                        }
                                    }
                                }
                            });
                        });

                        var selectname=['select[name="board_id[]"]','select[name="direction[][]"]','select[name="core_dia[][]"]'];
                        var selectvar=["board_id",'direction','core_dia'];
                        selectname.forEach(function (selecttype,selectindex) {
                                let tr = $('tr[data-id="' + backupdetailoo + '"]').find(selectname[selectindex]);
                            tr.each(function (index) {
                                var data = backupdetail[backupdetailoo];
                                console.log(data);
                                if(data[selectvar[selectindex]]){
                                    var title=data[selectvar[selectindex]];
                                    this.style.setProperty('background-color', '#c0f1c0', 'important');
                                    this.setAttribute('title', title[0]);
                                }
                                if(data[selectvar[selectindex]]=="board_id"){
                                    var title=data['material'];
                                    this.style.setProperty('background-color', '#c0f1c0', 'important');
                                    this.setAttribute('title', title[0]['product_name']);
                                }


                            });

                                console.log(tr);
                        })
                        let tr2 = $('tr[data-id="' + backupdetailoo + '"]').find('.sku_qty1');
                        tr2.each(function (index) {
                            if(backupdetail[backupdetailoo]['sku_qty1']){
                              var datacheck=backupdetail[backupdetailoo]['sku_qty1'];
                              if(datacheck['new_data']){
                                  if(datacheck['new_data'][index]){
                                      if(parseInt(datacheck['new_data'][index])>parseInt(datacheck['old_data'][index])){
                                   this.style.setProperty('background-color', '#c0f1c0', 'important');
                                   this.setAttribute('title', datacheck['old_data'][index]);
                               }else if(parseInt(datacheck['old_data'][index])>parseInt(datacheck['new_data'][index])){
                                   this.style.setProperty('background-color', '#ff9a9a', 'important');
                                   this.setAttribute('title', datacheck['old_data'][index]);
                               }
                                      }}else{
                                   // this.style.setProperty('background-color', '#c0f1c0', 'important');
                              }


                            }
                        });
                        let tr3 = $('tr[data-id="' + backupdetailoo + '"]').find('.no_of_sku');
                        tr3.each(function (index) {
                            if(backupdetail[backupdetailoo]['no_of_qty']){
                                var datacheck=backupdetail[backupdetailoo]['no_of_qty'];
                                if(datacheck){
                                    console.log(datacheck[0],datacheck[1],'as')
                                    if(parseInt(datacheck[0])>parseInt(datacheck[1])){
                                        this.style.setProperty('background-color', '#ff9a9a', 'important');
                                        this.setAttribute('title', datacheck[0]);
                                    } else if(parseInt(datacheck[1])>parseInt(datacheck[0])){
                                        this.style.setProperty('background-color', '#c0f1c0', 'important');
                                        this.setAttribute('title', datacheck[0]);
                                    }
                                }

                            }
                        });
                        let tr4 = $('tr[data-id="' + backupdetailoo + '"]').find('.dimensionall');
                        tr4.each(function (index) {
                            if(backupdetail[backupdetailoo]['dimension']){
                                var datacheck=backupdetail[backupdetailoo]['dimension'];

                                if(datacheck['new_data'][index]){
                                    if(parseFloat(datacheck['new_data'][index])>parseFloat(datacheck['old_data'][index])){
                                        this.style.setProperty('background-color', '#c0f1c0', 'important');
                                        this.setAttribute('title', datacheck['old_data'][index]);
                                    }else if(parseFloat(datacheck['old_data'][index])>parseFloat(datacheck['new_data'][index])){
                                        this.style.setProperty('background-color', '#ff9a9a', 'important');
                                        this.setAttribute('title', datacheck['old_data'][index]);
                                    }else{
                                        this.style.setProperty('background-color', '#c0f1c0', 'important');
                                    }
                                }

                            }
                        });          let tr5 = $('tr[data-id="' + backupdetailoo + '"]').find('.total_sku1');
                        tr5.each(function (index) {
                            if(backupdetail[backupdetailoo]['unit_quantity']){

                                var datacheck=backupdetail[backupdetailoo]['unit_quantity'];
                                if(datacheck){
                                    console.log(datacheck[0],datacheck[1],'as')
                                    if(parseInt(datacheck[0])>parseInt(datacheck[1])){
                                        this.style.setProperty('background-color', '#ff9a9a', 'important');
                                        this.setAttribute('title', datacheck[0]);
                                    } else if(parseInt(datacheck[1])>parseInt(datacheck[0])){
                                        this.style.setProperty('background-color', '#c0f1c0', 'important');
                                        this.setAttribute('title', datacheck[0]);
                                    }else{

                                    }
                                }

                            }
                        });





                        // $('select[name="board_id[]"]').each(function() {
                        //     this.style.setProperty('background-color', 'lightblue', 'important');
                        //     this.setAttribute('title', 'hi! hammad'); // Set title attribute using setAttribute() method
                        //
                        // });                        // Change color of options on hover and display value






                    });


                    // $(".gloss").each(function(index) {
                    //     var value = detailid[index];
                    //     // Add a new class to the current element based on the value
                    //     $(this).addClass("gloss-" + value);
                    //     if(backupdetail[index]['glass'][]){
                    //
                    //     }
                    //
                    //
                    //         console.log("Added class 'gloss-" + value + "' to element:", this);
                    // });




                </script>






                <script>
                    $('#edit_form').submit(function (event) {
                        var checkdata = 0;
                        // alert('ok');
                        event.preventDefault();

                        $('.error').empty();
                        $(".fulltable").find(".count").each(function (index) {
                            $(this).find(".first").attr('name', 'first[' + index + '][]');
                            $(this).find(".gloss").attr('name', 'gloss[' + index + '][]');
                            $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                            $(this).find(".cut").attr('name', 'cut[' + index + '][]');
                            $(this).find(".bossing").attr('name', 'bossing[' + index + '][]');
                            $(this).find(".pasting").attr('name', 'pasting[' + index + '][]');
                            $(this).find(".label_type").attr('name', 'label_type[' + index + '][]');
                            $(this).find(".no_of_label_per_roll").attr('name', 'no_of_label_per_roll[' + index + '][]');
                            // Mylor
                            $(this).find(".hanghole_type").attr('name', 'hanghole_type[' + index + '][]');
                            $(this).find(".hanghole").attr('name', 'hanghole[' + index + '][]');
                            $(this).find(".tearnotch").attr('name', 'tearnotch[' + index + '][]');
                            $(this).find(".micro").attr('name', 'micro[' + index + '][]');
                            $(this).find(".mil").attr('name', 'mil[' + index + '][]');
                            $(this).find(".zipper").attr('name', 'zipper[' + index + '][]');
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
                            $(this).find(".extra_finishes").attr('name', 'extra_finishes[' + index + '][]');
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
                           $(this).closest('tr').find('.countsku').remove();

                           var text = $('#sku').html();
                           var x = 1;
                           while (x < number) {
                               $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td><div class="col-md-6 col-xs-6 col-sm-6"> <input type="text" class="form-control sku_name" name="sku_name[]"  placeholder="Sku Name" > </div><div class="col-md-6 col-xs-6 col-sm-6"> <input type="text"  class="form-control sku_qty1" value="0" placeholder="Tier 1" > </div></td></tr>');
                               x = x + 1;
                           }
                           var text = $(this).closest('tr').find('.project_name').val();
                           $(this).closest('tr').find('.sku_name').val(text);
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
                    $(document).on('keyup', '.rate', function () {
                        var rate=$(this).val();
                        var thiss=$(this);
                        var total_qty=thiss.closest('table').find('.total_sku1').val()
                        var price=parseInt(total_qty)*parseFloat(rate);

                        thiss.closest('table').find('.price').val(price);
                    });

                </script>

    @stop
