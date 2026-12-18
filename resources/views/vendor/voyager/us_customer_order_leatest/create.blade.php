@extends('voyager::master')
@php  $jobcardss=new App\Models\UsCustomerOrderLastest();
    $mainurl="us-customer-order-latests";
@endphp
@can('add',$jobcardss)
    @section('css')
        <style>
            .sample_image {
                position: relative;
            }

            .image_remove {
                position: absolute;
                right: 10px;
                top: -12px;
                background-color: transparent;
                border: none;
                color: red;
                font-size: 30px;
            }

            li {
                font-size: 15px;
            }
        </style>
    @stop
    @php
        $filetypes = \App\Models\FileType::wherenotin('id',[7,8])->get();
    @endphp

    @section('content')
        <html lang="en" dir="ltr">
        @include('vendor.voyager.us_customer_order_leatest.head')
        <body>
        <form action="{{url("admin/projects/$serial/create-rfq")}}" method="POST" enctype="multipart/form-data"
              id="myForm">
            {{ csrf_field() }}
            <div class="col-md-10 col-md-offset-1" style="background-color: white;border-radius: 30px;margin-top: 52px">
                <legend style="padding-left: 20px;padding: 11px" class="" style="">Add New Query::</legend>
                <div class="row" style="display:flex;align-items:center">
                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Company Name</label>
                        <select class="form-control select2 customer_id"
                                style="font-weight: bold;background-color: #F7F7F9 !important"
                                name="customer_id" required>
                            <option readonly value="">Select One</option>
                            @foreach($customers as $customer)
                                <option data-customer_ship_to="{{$customer->customer_ship_to}}"
                                        value="{{$customer->id}}"
                                        data-currency="{{$customer->currency}}">{{$customer->company_name}}
                                    <span style="font-weight: bold;margin-right: 10px">({{$customer->address}} , {{$customer->street}} , {{$customer->city}}, {{$customer->state}}, {{$customer->zipcode}}) <span style="color: blue !important;">({{ @$customer->representative_name->name}})</span></span>
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Sales Representative</label>
                        @if( Auth::user()->hasRole('admin') )
                            <select class="form-control select2" name="sale_representative_id"
                                    required>
                                <option readonly value="">Select One</option>
                                @foreach($sale_represents as $sale_represent)
                                    <option
                                        @if(@$customer_query->representative_id == $sale_represent->id) selected
                                        @endif value="{{$sale_represent->id}}">{{$sale_represent->name}}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="sale_representative_id"
                                   value="{{Auth::user()->id}}">
                            <input type="text" class="form-control"
                                   value="{{Auth::user()->name}}">
                        @endif
                    </div>
                    <div class="col-md-4 col-xs-4 col-sm-4">
                        <label>Date</label>
                        <input type="date" class="form-control" value="{{date('Y-m-d')}}" name="job_date" required>
                    </div>
                </div>
                <table class="table table-striped fulltable" id="myTable" style="background-color: white">
                    <tbody id="acc_table">
                    <tr class="count">
                        <td>
                            <div class="col-md-12">
                                <h3 class=" "
                                    style="padding: 8px;margin-left:-16px;padding-left:44px;font-size:20px;border-radius: 26px;background-color: rgb(222, 222, 222);display: flex;justify-content: space-between">
                                    Project 1
                                    <div class="addline"
                                         style="display: flex; padding-right: 50px; gap: 10px; align-items: center;">
                                        <img src="/img/plus.png" alt="add" style="height: fit-content;">
                                        <p style="color: #0aacff;font-weight: 800;font-size: 12px;margin-top: 10px;">
                                            Add New Product</p></div>
                                </h3>
                            </div>
                            <div style="margin-top: 100px">
                                @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                            </div>


                        </td>
                    </tr>
                    </tbody>
                </table>
                <button type="submit" id="save"
                        {{--onClick="valthis()"--}} class="btn btn-primary generate save">Submit</button>
                <br>
                <br>
                <br>
            </div>


        </form>


        <div id="adddata" class="hidden">
            <tr class="count">
                <td>
                    @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                </td>
            </tr>
        </div>
{{--        @include('vendor.voyager.us_customer_order_leatest.create.all_subcategory')--}}
{{--        @include('vendor.voyager.us_customer_order_leatest.finishes.include_finishes_all')--}}


{{--        <div id="add_box" class="hidden">--}}
{{--            @include('vendor.voyager.us_customer_order_leatest.create.add_box')--}}
{{--        </div>--}}
{{--        <div id="add_rigidbox" class="hidden">--}}
{{--            @include('vendor.voyager.us_customer_order_leatest.create.add_rigidbox')--}}
{{--        </div>--}}

{{--        <div id="add_mailer" class="hidden">--}}
{{--            @include('vendor.voyager.us_customer_order_leatest.create.add_mailer')--}}
{{--        </div>--}}
{{--        <div id="add_label" class="hidden">--}}
{{--            @include('vendor.voyager.us_customer_order_leatest.create.add_label')--}}
{{--        </div>--}}

        <div id="dimension" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.create.dimension')
        </div>
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>
        <div id="sku2" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku2')
        </div>

{{--        <div id="add_category" class="hidden">--}}
{{--            @include('vendor.voyager.us_customer_order_leatest.create.add_category')--}}
{{--        </div>--}}
{{--        <div id="sinalite_data" class="hidden">--}}
{{--            @include('vendor.voyager.us_customer_order_leatest.create.sinalite')--}}
{{--        </div>--}}

        {{--@dd('as')--}}

        @stop
        @else
            @include('vendor.voyager.errors.authenticate_error')

        @endcan
        @section('javascript')
            @include('vendor.voyager.us_customer_order_leatest.query.project-attachments-assets')
            <script>


                $(document).on('click', '.holographic-extra_finishes', function () {
                    if ($(this).prop('checked')) {
                        $(this).closest('div.row').find('.holographic-options').css('display', 'block');
                    } else {
                        $(this).closest('div.row').find('.holographic-options input[type="checkbox"]').prop('checked', false);
                        $(this).closest('div.row').find('.holographic-options').css('display', 'none');
                    }
                });


                // $(document).on('click','#save',function(event) {
                $('#myForm').submit(function (event) {
                    var checkdata = 0;
                    // alert('ok');
                    event.preventDefault();
                    // return false;
// alert('ok');
                    $('.error').empty();

                    $(".fulltable").find(".count").each(function (index) {

                        var s = index;
                        $(this).find(".findid").html(s);


                        var type = $(this).closest('tr').find('.type_main').val();
                        // alert(type);

                        if (type == 1 || type == 3 || type == 2) {
                            var checkboxes = $(this).closest('tr').find('.gloss');
                            var isChecked = false;

                            for (var i = 0; i < checkboxes.length; i++) {
                                if (checkboxes[i].checked) {
                                    isChecked = true;
                                    break;
                                }
                            }

                            if (isChecked) {

                            } else {
                                checkdata = 1;
                                alert('Data Mising Gloss');

                            }
                        }
                        if (type == 1 || type == 3) {

                            var checkboxes = $(this).closest('tr').find('.first');
                            var isChecked = false;

                            for (var i = 0; i < checkboxes.length; i++) {
                                if (checkboxes[i].checked) {
                                    isChecked = true;
                                    break;
                                }
                            }

                            if (isChecked) {

                            } else {
                                checkdata = 1;
                                alert('Data Mising ');
                                return false;
                            }
                        }
                        if (type == 1) {

                            var checkboxes = $(this).closest('tr').find('.cut');
                            var isChecked = false;

                            for (var i = 0; i < checkboxes.length; i++) {
                                if (checkboxes[i].checked) {
                                    isChecked = true;
                                    break;
                                }
                            }

                            if (isChecked) {

                            } else {
                                // checkdata = 1;
                                // alert('Data Mising Cut');
                                // return false;
                            }
                        }

                        if (type == 2) {

                            var checkboxes = $(this).closest('tr').find('.tearnotch');
                            var isChecked = false;

                            for (var i = 0; i < checkboxes.length; i++) {
                                if (checkboxes[i].checked) {
                                    isChecked = true;
                                    break;
                                }
                            }

                            if (isChecked) {

                            } else {
                                checkdata = 1;
                                alert('Data Mising  Tear Notch');
                                return false

                            }
                        }


                        //Folding Carton
                        $(this).find(".first").attr('name', 'first[' + index + '][]');
                        $(this).find(".gloss").attr('name', 'gloss[' + index + '][]');
                        $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                        $(this).find(".cut").attr('name', 'cut[' + index + '][]');
                        $(this).find(".bossing").attr('name', 'bossing[' + index + '][]');
                        $(this).find(".pasting").attr('name', 'pasting[' + index + '][]');
                        $(this).find(".label_type").attr('name', 'label_type[' + index + '][]');
                        $(this).find(".no_of_label_per_roll").attr('name', 'no_of_label_per_roll[' + index + '][]');
                        $(this).find(".maximum_roll_dia").attr('name', 'maximum_roll_dia[' + index + '][]');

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
                        $(this).find(".board_id").attr('name', 'board_id[' + index + ']');

                        // $(this).find(".thickness_mil").checkdata('name', 'thickness_mil[' + index + '][]');
                        // $(this).find(".thickness_micro").checkdata('name', 'thickness_micro[' + index + '][]');


                        //Label
                        $(this).find(".extra_finishes").attr('name', 'extra_finishes[' + index + '][]');


                        $(this).find(".checkbox1").attr('name', 'checkbox' + index);







                    });
                    event.preventDefault();
// alert('ok');
                    if (checkdata == 0) {
                        // alert('congratulation')
                        $(this).unbind('submit').submit();

                    } else {
                        alert('error')

                    }
                });


            </script>


            <script>
                $(document).ready(function () {
                    $(document).on('click', '.image_remove', function () {
                        var url = $(this).data('url')
                        $(this).parent().remove()
                        deleteFile(url)
                    })
                })

                function deleteFile(url) {

                    var storage = firebase.storage();

                    var fileName = url.split("?")[0].split("/o/").slice(1)[0]

                    var filePath = fileName.replaceAll("%2F", "/")

                    var fileRef = storage.ref().child(filePath);

                    // Delete the file
                    fileRef.delete()
                        .then(function () {
                            console.log('File deleted successfully');
                        })
                        .catch(function (error) {
                            // Handle error
                            console.log('Error deleting file:', error);
                        });
                }


            </script>
            <script>
                $(document).ready(function () {

                    $(document).on('click', '.addline', function () {

                        var x = $('#myTable tbody .count').length;
                        var rowCount = parseInt(x) + 1;
                        var text = $('#adddata').html();
                        $('#acc_table').append('<tr class="count"><td><div class="MuiBox-root css-1opm0co" style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);"> <div class="MuiBox-root css-70qvj9" style="height: 50px;"><h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root projectname" ></h5></div> <div class="inner_section delete" style="padding-right: 50px;"><img src="/img/delete.svg" alt="add"></div> </div>' + text + '</td></tr>');
                        refresh();
                    });

                });
            </script>
            <script>
                $(document).ready(function () {
                    $(document).on('click', '.delete', function () {
                        // alert("as");
                        $(this).closest(".count").remove();
                        refresh();
                    });
                });
            </script>
            <script>
                function refresh() {
                    $('#acc_table .count').each(function (index) {
                        var x = index;
                        var x = parseInt(x) + 1;
                        $(this).closest("tr").find(".projectname").text("Project " + x);
                    });
                }
            </script>
            <script>
                $(document).ready(function () {


                    var time = $('.shipping_service_select').find(":selected").attr('data-browse');
                    console.log(time)
                    $('.shipping_service_select').closest('div.row').find('.turnaroundtime').val(time);


                    {{--$(document).on('click', '.usorderimg', function () {--}}
                    {{--    let userorderimg = $(this);--}}
                    {{--    //--}}
                    {{--    let img_type = $(this).attr('data-action');--}}
                    {{--    $.ajax({--}}
                    {{--        url: '/admin/get/finishes/' + img_type,--}}
                    {{--        method: 'GET',--}}
                    {{--        success: function (response) {--}}


                    {{--            let imgtype_id = userorderimg.attr('data-action');--}}
                    {{--            var text = $('#all_subcategory' + imgtype_id).html();--}}
                    {{--            --}}{{--var text1 = $('#{{$imagetype->processing_file_id}}').html();--}}
                    {{--            console.log('start')--}}
                    {{--            console.log(imgtype_id)--}}
                    {{--            console.log(text)--}}
                    {{--            // console.log(text1)--}}
                    {{--            console.log('end')--}}
                    {{--            // userorderimg.closest("tr").find('.main').hide();--}}
                    {{--            // userorderimg.closest("tr").find('.main2').append(text);--}}
                    {{--            // userorderimg.closest("tr").find('.processing_data_section').append(text1);--}}
                    {{--            --}}{{--userorderimg.closest("tr").find('.type_main').val({{$imagetype->type}});--}}


                    {{--        },--}}
                    {{--        error: function (xhr, status, error) {--}}

                    {{--            console.error('Error duplicating order:', error);--}}
                    {{--        }--}}
                    {{--    });--}}

                    {{--    $(this).closest("tr").find('.processing_data_section').empty();--}}


                    {{--});--}}


{{--                    @foreach($filetypes as $keyfile=>$imagetype)--}}
{{--                    $(document).on('click', '.section10{{$keyfile}}', function () {--}}
{{--                        let current_section=$(this);--}}

{{--                        current_section.closest("tr").find('.processing_data_section').empty();--}}
{{--                        console.log('oksss ')--}}

{{--                        var text = $('#all_subcategory{{$imagetype->id}}').html();--}}
{{--                        let url="/admin/get/finishes/{{$imagetype->id}}";--}}
{{--                        $.ajax({--}}
{{--                            url:url,--}}
{{--                            method: 'GET',--}}
{{--                            success: function (text1) {--}}

{{--                                console.log(text)--}}
{{--                                console.log(text1)--}}
{{--                                current_section.closest("tr").find('.main').hide();--}}
{{--                                current_section.closest("tr").find('.main2').append(text);--}}
{{--                                current_section.closest("tr").find('.processing_data_section').append(text1);--}}
{{--                                current_section.closest("tr").find('.type_main').val({{$imagetype->type}});--}}



{{--                            },--}}
{{--                            error: function (xhr, status, error) {--}}

{{--                                console.error('Error duplicating order:', error);--}}
{{--                            }--}}
{{--                        });--}}



{{--                    });--}}
{{--                    @endforeach--}}




                    @foreach($filetypes as $keyfile=>$imagetype)
                    $(document).on('click', '.section10{{$keyfile}}', function () {
                        console.log('ok ')
                        $(this).closest("tr").find('.processing_data_section').empty();

                        var text = $('#all_subcategory{{$imagetype->id}}').html();

                        var text1 = $('#{{$imagetype->processing_file_id}}').html();

                        $(this).closest("tr").find('.main').hide();
                        $(this).closest("tr").find('.main2').append(text);
                        $(this).closest("tr").find('.processing_data_section').append(text1);
                        $(this).closest("tr").find('.type_main').val({{$imagetype->type}});
                    });
                    @endforeach



                    $(document).on('click', '.section4', function () {
                        var img = $(this).closest("div").find(".mainimg").val();
                        var name = $(this).closest("div").find(".mainname").val();
                        var id = $(this).closest("div").find(".mainid").val();
                        var dimension_name = $(this).closest("div").find(".dimension_name").val();
                        var radioValue = $(this).closest("div").find(".dimension_total").val();
                        var text = $('#dimension').html();
                        console.log(img, name, id, dimension_name, radioValue)
                        $(this).closest("tr").find(".mainboxtype").css("display", "none");
                        $(this).closest("tr").find(".mainbox").append(text);
                        $(this).closest("tr").find(".imagesection").attr("src", img);
                        $(this).closest("tr").find(".imagetextsection").text(name);
                        $(this).closest("tr").find(".imagesectionid").val(id);
                        x = 1;
                        while (x <= radioValue) {
                            // console.log(JSON.parse(dimension_name));
                            var myArr2 = JSON.parse(dimension_name);
                            var html = '';
                            html += ' <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">' + myArr2[x - 1] + ' </label> <input step="any" type="number" required name="dimensionall[][]" class="form-control dimensionall" >';
                            $(this).closest("tr").find('.dimension_append').append(html);
                            x++;
                        }
                    });
                    $(document).on('click', '.section34', function () {
                        var img = $(this).closest("div").find(".mainimg").val();
                        var name = $(this).closest("div").find(".mainname").val();
                        var id = $(this).closest("div").find(".mainid").val();
                        var dimension_name = $(this).closest("div").find(".dimension_name").val();
                        var radioValue = $(this).closest("div").find(".dimension_total").val();
                        var text = $('#dimension').html();
                        console.log(img, name, id, dimension_name, radioValue)
                        $(this).closest("tr").find(".mainboxtype").css("display", "none");
                        $(this).closest("tr").find(".mainbox").append(text);
                        $(this).closest("tr").find(".imagesection").attr("src", img);
                        $(this).closest("tr").find(".imagetextsection").text(name);
                        $(this).closest("tr").find(".imagesectionid").val(id);
                        // alert(radioValue);
                        x = 1;
                        while (x <= radioValue) {
                            console.log("checkkkkkkkkk");
                            var myArr2 = JSON.parse(dimension_name);
                            var html = '';
                            html += ' <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">' + myArr2[x - 1] + ' </label> <input step="any" type="number" required name="dimensionall[][]" class="form-control dimensionall" >';
                            $(this).closest("tr").find('.dimension_append').append(html);
                            x++;
                        }
                    });
                    $(document).on('click', '.section5', function () {
                        var img = $(this).closest("div").find(".mainimg").val();
                        var name = $(this).closest("div").find(".mainname").val();
                        var id = $(this).closest("div").find(".mainid").val();
                        var dimension_name = $(this).closest("div").find(".dimension_name").val();
                        var radioValue = $(this).closest("div").find(".dimension_total").val();
                        var text = $('#dimension').html();
                        console.log(img, name, id, dimension_name, radioValue)
                        $(this).closest("tr").find(".mainmailertype").css("display", "none");
                        $(this).closest("tr").find(".mainmailer").append(text);
                        $(this).closest("tr").find(".imagesection").attr("src", img);
                        $(this).closest("tr").find(".imagetextsection").text(name);
                        $(this).closest("tr").find(".imagesectionid").val(id);
                        x = 1;
                        while (x <= radioValue) {
                            // console.log(JSON.parse(dimension_name));
                            var myArr2 = JSON.parse(dimension_name);
                            var html = '';
                            html += ' <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">' + myArr2[x - 1] + ' </label> <input type="number" step="any" required name="dimensionall[][]"  class="form-control dimensionall" >';
                            $(this).closest("tr").find('.dimension_append').append(html);
                            x++;
                        }


                    });
                    $(document).on('click', '.section6', function () {
                        var img = $(this).closest("div").find(".mainimg").val();
                        var name = $(this).closest("div").find(".mainname").val();
                        var id = $(this).closest("div").find(".mainid").val();
                        var dimension_name = $(this).closest("div").find(".dimension_name").val();
                        var radioValue = $(this).closest("div").find(".dimension_total").val();
                        var text = $('#dimension').html();
                        console.log(img, name, id, dimension_name, radioValue)
                        $(this).closest("tr").find(".mainlabeltype").css("display", "none");
                        $(this).closest("tr").find(".mainlabel").append(text);
                        $(this).closest("tr").find(".imagesection").attr("src", img);
                        $(this).closest("tr").find(".imagetextsection").text(name);
                        $(this).closest("tr").find(".imagesectionid").val(id);
                        x = 1;
                        while (x <= radioValue) {
                            // console.log(JSON.parse(dimension_name));
                            var myArr2 = JSON.parse(dimension_name);
                            var html = '';
                            html += ' <label style="padding: 10px;font-weight: 800;font-size: 15px;margin-top: -4px;">' + myArr2[x - 1] + ' </label> <input step="any" type="number" required name="dimensionall[][]" class="form-control dimensionall" >';
                            $(this).closest("tr").find('.dimension_append').append(html);
                            x++;
                        }
                    });
                });
                $(document).on('keyup', '.no_of_sku', function () {
                    $(this).closest('tr').find('.countsku').remove();
                    var number = $(this).val();
                    var text = $('#sku').html();
                    var x = 1;
                    while (x < number) {
                        $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td>' + text + '</td></tr>');
                        x = x + 1;
                    }
                    var text = $(this).closest('tr').find('.project_name').val();
                    $(this).closest('tr').find('.sku_name').each(function (index) {
                        var x = index + 1;
                        $(this).val(text + ' ' + x)
                    });
                    var text = $(this).closest('tr').find('.project_name').val();


                });
                $(document).on('keyup', '.no_of_sku2', function () {
                    // alert('2');
                    $(this).closest('tr').find('.countsku').remove();
                    var number = $(this).val();
                    var text = $('#sku2').html();
                    var x = 1;
                    while (x < number) {
                        $(this).closest('tr').find('.appendsku2').append('<tr class="countsku"><td>' + text + '</td></tr>');
                        x = x + 1;
                    }
                    var text = $(this).closest('tr').find('.project_name').val();
                    var id = $(this).closest('tr').find('.sinalite_material_option').val();
                    check($(this).closest('tr').find('.sinalite_material_option'), id)
                    $(this).closest('tr').find('.sku_name').each(function (index) {
                        var x = index + 1;
                        $(this).val(text + ' ' + x)

                    });


                });
                $(document).on('keyup', '.project_name', function () {
                    var text = $(this).val();
                    $(this).closest('tr').find('.sku_name').each(function (index) {
                        var x = index + 1;

                        $(this).val(text + ' ' + x)

                    });
                });
                $(document).on('click', '.gotomain', function () {
                    // alert('ok');
                    $(this).closest("tr").find('.main').show();
                    $(this).closest("tr").find('.main2').empty();
                    $(this).closest("tr").find('.main3').empty();
                });
                $(document).on('keyup', '.sku_qty1', function () {
                    var sum = 0;
                    var thiss = $(this);

                    $(this).closest('table').find('.sku_qty1').each(function () {
                        console.log("as")
                        var x = $(this).val();
                        if (x == "") {
                            x = 0;
                        }
                        console.log("value", x)
                        sum = sum + parseInt(x);  // Or this.innerHTML, this.innerText
                    });
                    // alert(sum);
                    thiss.closest('table').find('.total_sku1').val(sum);
                });
                $(document).on('keyup', '.sku_qty2', function () {
                    var sum = 0;
                    var thiss = $(this);
                    $(this).closest('table').find('.sku_qty2').each(function () {
                        console.log("as")
                        var x = $(this).val();
                        if (x == "") {
                            x = 0;
                        }
                        console.log("value", x)
                        sum = sum + parseInt(x);  // Or this.innerHTML, this.innerText
                    });
                    thiss.closest('table').find('.total_sku2').val(sum);

                });
                $(document).on('keyup', '.sku_qty3', function () {
                    var sum = 0;
                    var thiss = $(this);

                    $(this).closest('table').find('.sku_qty3').each(function () {
                        console.log("as")
                        var x = $(this).val();
                        if (x == "") {
                            x = 0;
                        }
                        console.log("value", x)
                        sum = sum + parseInt(x);  // Or this.innerHTML, this.innerText
                    });
                    thiss.closest('table').find('.total_sku3').val(sum);
                });
                $(document).on('change', '.sku_qty1', function () {
                    var sum = 0;
                    var thiss = $(this);

                    $(this).closest('table').find('.sku_qty1').each(function () {
                        console.log("as")
                        var x = $(this).val();
                        if (x == "") {
                            x = 0;
                        }
                        console.log("value", x)
                        sum = sum + parseInt(x);  // Or this.innerHTML, this.innerText
                    });
                    // alert(sum);
                    thiss.closest('table').find('.total_sku1').val(sum);
                });
                $(document).on('change', '.sku_qty2', function () {
                    var sum = 0;
                    var thiss = $(this);
                    $(this).closest('table').find('.sku_qty2').each(function () {
                        console.log("as")
                        var x = $(this).val();
                        if (x == "") {
                            x = 0;
                        }
                        console.log("value", x)
                        sum = sum + parseInt(x);  // Or this.innerHTML, this.innerText
                    });
                    thiss.closest('table').find('.total_sku2').val(sum);

                });
                $(document).on('change', '.sku_qty3', function () {
                    var sum = 0;
                    var thiss = $(this);

                    $(this).closest('table').find('.sku_qty3').each(function () {
                        console.log("as")
                        var x = $(this).val();
                        if (x == "") {
                            x = 0;
                        }
                        console.log("value", x)
                        sum = sum + parseInt(x);  // Or this.innerHTML, this.innerText
                    });
                    thiss.closest('table').find('.total_sku3').val(sum);
                });


            </script>

            <script>
                $(document).ready(function () {
                    $(document).on('click', '.sinalite', function () {
                        // alert('as');
                        $(this).closest("tr").find('.processing_data_section').empty();
                        $(this).closest("tr").find('.sinalite_remove_sku').remove();

                        var text = $('#add_category').html();
                        var text1 = $('#sinalite_data').html();
                        //
                        $(this).closest("tr").find('.main').hide();
                        $(this).closest("tr").find('.main3').empty();
                        $(this).closest("tr").find('.main3').append(text);
                        $(this).closest("tr").find('.processing_data_section').append(text1);
                        $(this).closest("tr").find('.type_main').val(5);
                        $(this).closest('tr').find('.all_append').empty();
                    });
                    $(document).on('click', '.sinalite1', function () {
                        var material = $(this).closest("div").find(".sinalite_material").val();
                        var name = $(this).closest("div").find(".sinalite_name").val();
                        var img = $(this).closest("div").find(".sinalite_img").val();
                        var id = $(this).closest("div").find(".sinalite_id").val();

                        // alert(material);
                        var text = $('#dimension').html();
// alert(text);
                        console.log(img, name, id, material)
                        material = jQuery.parseJSON(material);
                        console.log(material)
                        $(this).closest('tr').find('.sinalite_material_option').empty();
                        var thiss = $(this);
                        $(this).closest('tr').find('.sinalite_material_option').append('<option val="">Please Select</option>');


                        $(this).closest("tr").find(".sinalite_category_type").css("display", "none");
                        $(this).closest("tr").find(".sinalite_category_type1").append(text);
                        $(this).closest("tr").find(".imagesection").attr("src", img);
                        $(this).closest("tr").find(".imagetextsection").text(name);
                        $(this).closest("tr").find(".imagesectionid").val(id);
                        $(this).closest("tr").find(".dimension_append").append('<div class="form-group" style="display: flex"> <div><h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;"> Type:</h4></div> <select class="form-control sinalite_material_option"  required name="board_id[]" style="margin-left: 10px"> </select> </div>');
                        $.each(material, function (index, object) {
                            thiss.closest('tr').find('.sinalite_material_option').append('<option value="' + object.sinalite_id + '">' + object.name + '</option>');
                        });


                    });
                });

            </script>
            <script>


                $(document).on('change', '.shipping_charges_select', function () {
                    var name = $(this).val();
                    if (name == 'The shipping charge will be applied separately.') {
                        $(this).closest('tr').find('.shipping_charges').prop('readonly', false);
                    } else {
                        $(this).closest('tr').find('.shipping_charges').prop('readonly', true);
                        $(this).closest('tr').find('.shipping_charges').val(0);
                    }

                });
                $(document).on('change', '.shipping_service_select', function () {
                    var time = $(this).find(":selected").attr('data-browse');
                    var turnaroundtime_input = $(this).closest('div.row').find('.turnaroundtime').val(time);

                });

            </script>


            <script>
                $('.customer_id').on('change', function () {
                    // alert('as');
                    var selection = $(this).find('option:selected');
                    var customer_ship_to = selection.data('customer_ship_to');
// alert(open_payments);
//             alert(customer_ship_to);
//             alert(selection);

                    var div = $('.shipment_id');

                    var modal_body = $('#modal_body');
                    var modal_header = $('#modal_header');
                    div.empty();
                    modal_body.empty();
                    modal_header.empty();

                    div.append('<option value="">Select One</option>');
                    $.each(customer_ship_to, function (index, value) {
                        div.append('<option  value=' + value.id + '>' + value.company_name + ' (' + value.address + ' ,' + value.street + ' ,' + value.city + ' ,' + value.state + ' ,' + value.zipcode + '</option>');
                    });

                });
            </script>
            <script>
                $(document).on('click', '.section6', function () {
                    let img_id = $(this).find('input.mainid').val()
                    if (img_id == 29) {
                        $(this).closest('tr').find('input[value="Matt Lamination"]').attr('disabled', true)
                    }

                });
            </script>

    @stop

