@extends('voyager::master')

@php  $board_pattern= new \App\BiotechBoardPatternFinishesSync(); @endphp
@can('browse',$board_pattern)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Biotech Sync Board Pattern
                        <span
                            style="margin-left: 20px;color: red">This System is Sync With Biotech Erp System</span>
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

            <meta name="csrf-token" content="{{ csrf_token() }}">
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">

            @if($materials)
                <ul class="nav nav-tabs">
                    <li class="active nav-tab"><a data-toggle="tab" href="#materials">Material</a></li>
                    <li class="nav-tab"><a data-toggle="tab"        href="#boards">Boards</a></li>
                    <li class="nav-tab"><a data-toggle="tab"     href="#patterns">Patterns</a></li>
                    <li class="nav-tab"><a data-toggle="tab" href="#finishes">Finishes</a></li>
                    <li class="nav-tab"><a data-toggle="tab" href="#machines">Machines</a></li>

                </ul>
                <div class="tab-content">
                    <div id="materials" class="tab-pane fade in  active">
                        <div class="row">
                            <div class="col-md-12">

                                <div class="panel panel-bordered">
                                    <div class="panel-body">


                                        <div class="table-responsive">
                                            <table id="" class="table table-hover example-table">
                                                <thead>
                                                <tr>

                                                    <th>
                                                        Print247 Id
                                                    </th>
                                                    <th>
                                                        Name
                                                    </th>
                                                    <th>
                                                        Thickness
                                                    </th>
                                                    <th>
                                                        Gram
                                                    </th>

                                                    <th>
                                                        Type
                                                    </th>

                                                    <th colspan="2">
                                                        Patterns
                                                    </th>
                                                    <th colspan="2">
                                                        Boards
                                                    </th>


                                                    {{--                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($materials)>0)
                                                    @foreach($materials  as $material)
                                                        @php
                                                            $type=null;
                                                            if($material->type==1)
                                                                {
                                                                    $type='Mylar Bag';
                                                                }elseif ($material->type==2){
                                                                  $type='Folding Carton';
                                                                }elseif ($material->type==3){
                                                                  $type='Label';
                                                                }elseif ($material->type==4){
                                                                  $type='Rigid Box';
                                                                }elseif ($material->type==6){
                                                                  $type='Banner';
                                                                }elseif ($material->type==7){
                                                                  $type='Cards';
                                                                }elseif ($material->type==8){
                                                                  $type='Boucher';
                                                                }elseif ($material->type==9){
                                                                  $type='Outer Wear';
                                                                }elseif ($material->type==10){
                                                                  $type='Others';
                                                                }
                                                        @endphp


                                                        <tr>
                                                            <td class="print247-material-id">{{@$material->id}}</td>
                                                            <td>{{@$material->product_name}}</td>
                                                            <td>{{@$material->thickness}}</td>
                                                            <td>{{@$material->gram}}</td>
                                                            <td>{{@$type}}</td>

                                                            <td colspan="2">
                                                                <select class="dropdown pattern-dropdown select2">
                                                                    <option>Select Pattern</option>
                                                                    @foreach($patterns as $pattern)
                                                                        <option
                                                                            value="{{$pattern['id']}}"
                                                                            @if(@$material->biotech_pattern_id==$pattern['id']) selected @endif>{{$pattern['name']}}</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>
                                                            <td colspan="2">
                                                                <select class="dropdown board-dropdown select2">
                                                                    <option>Select Board</option>
                                                                    @foreach($boards as $board)
                                                                        <option
                                                                            value="{{$board['id']}}"
                                                                            @if(@$material->biotech_board_id==$board['id']) selected @endif>{{$board['name']}}</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>


                                                        </tr>
                                                    @endforeach
                                                @else

                                                    <tr>
                                                        <td colspan="6">No Board Found!</td>
                                                    </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="boards" class="tab-pane fade in ">
                        <div class="row">
                            <div class="col-md-12">

                                <div class="panel panel-bordered">
                                    <div class="panel-body">


                                        <div class="table-responsive">
                                            <table id="" class="table table-hover example-table">
                                                <thead>
                                                <tr>

                                                    <th>
                                                        Biotech Id
                                                    </th>
                                                    <th>
                                                        Name
                                                    </th>
                                                    <th>
                                                        Board Type
                                                    </th>
                                                    <th>
                                                        Category
                                                    </th>

                                                    <th>
                                                        Exclude From Gram
                                                    </th>

                                                    <th>
                                                        Display Name
                                                    </th>


                                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($boards)>0)
                                                    @foreach($boards  as $board)

                                                        <tr>
                                                            <td>{{@$board['id']}}</td>
                                                            <td>{{@$board['name']}}</td>
                                                            <td>{{@$board['board_type']}}</td>
                                                            <td>{{@$board['category']}}</td>
                                                            <td>{{@$board['exclude_from_gram']}}</td>
                                                            <td>{{@$board['display_name']}}</td>
                                                        </tr>
                                                    @endforeach
                                                @else

                                                    <tr>
                                                        <td colspan="6">No Board Found!</td>
                                                    </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="patterns" class="tab-pane fade">
                        <div class="row">
                            <div class="col-md-12">

                                <div class="panel panel-bordered">
                                    <div class="panel-body">


                                        <div class="table-responsive">
                                            <table id="" class="table table-hover example-table">
                                                <thead>
                                                <tr>

                                                    <th>
                                                        Biotech Id
                                                    </th>
                                                    <th>
                                                        Name
                                                    </th>
                                                    <th>
                                                        Pattern Film Name
                                                    </th>
                                                    <th>
                                                        Display Name
                                                    </th>
                                                    <th>
                                                        Weight in Gram
                                                    </th>


                                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($patterns)>0)
                                                    @foreach($patterns  as $pattern)

                                                        <tr>
                                                            <td>{{@$pattern['id']}}</td>
                                                            <td>{{@$pattern['name']}}</td>
                                                            <td>{{@$pattern['pattern_film_name']}}</td>
                                                            <td>{{@$pattern['display_name']}}</td>
                                                            <td>{{@$pattern['weight_in_gram']}}</td>

                                                        </tr>
                                                    @endforeach
                                                @else

                                                    <tr>
                                                        <td colspan="6">No Board Found!</td>
                                                    </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="finishes" class="tab-pane fade in ">
                        <div class="row">
                            <div class="col-md-12">

                                <div class="panel panel-bordered">
                                    <div class="panel-body">


                                        <div class="table-responsive">
                                            <table id="" class="table table-hover example-table">
                                                <thead>
                                                <tr>

                                                    <th style="background-color: black;color: white;">
                                                        Print247 Id
                                                    </th>
                                                    <th style="background-color: black;color: white;">
                                                        Attribute Name
                                                    </th>
                                                    <th style="background-color: black;color: white;">
                                                        type
                                                    </th>


                                                    <th colspan="2" style="background-color: black;color: white;">
                                                        Biotech Attributes
                                                    </th>


                                                    {{--                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($attributes)>0)
                                                    @foreach($attributes  as $attr)

                                                        <tr>
                                                            <td class="print247-material-id">{{@$attr->id}}</td>
                                                            <td>{{@$attr->title}}</td>
                                                            <td>{{@$attr->show_type}}</td>


                                                            <td colspan="2">
                                                                <select class="dropdown attribute-dropdown select2">
                                                                    <option value="{{null}}">Select Biotech Attribute
                                                                    </option>
                                                                    @foreach($biotech_finishes as $finish)

                                                                        <option value="{{$finish['id']}}"
                                                                                @if(@$finish['id']==$attr->biotech_id)  selected @endif>{{$finish['name']}}</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>

                                                        <tr>
                                                            <th style="background-color: #7a7272;color: white;">
                                                                Print247 Id
                                                            </th>
                                                            <th colspan="3"
                                                                style="background-color: #7a7272;color: white;">
                                                                Attribute Option Name
                                                            </th>
                                                            <th style="background-color: #7a7272;color: white;"
                                                                colspan="3">Biotech Attribute Options
                                                            </th>
                                                        </tr>

                                                        @foreach($attr->queryAttributeOptions as $attribute_option)

                                                            <tr>
                                                                <td class="print247-material-id">{{@$attribute_option->id}}</td>
                                                                <td colspan="3">{{@$attribute_option->title}}</td>

                                                                <td colspan="2">

                                                                    <select
                                                                        class="dropdown attribute-option-dropdown select2">
                                                                        <option value="{{null}}">Select Attribute
                                                                            Option
                                                                        </option>

                                                                        @foreach(@$biotech_finishes_options as $option)
                                                                            <option value="{{$option['id']}}"
                                                                                    @if(@$attribute_option->biotech_id==$option['id']) selected @endif>{{$option['name']}}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                        @if($loop->remaining!=0)
                                                            <tr>

                                                                <th style="background-color: black;color: white;">
                                                                    Print247 Id
                                                                </th>
                                                                <th style="background-color: black;color: white;">
                                                                    Attribute Name
                                                                </th>
                                                                <th style="background-color: black;color: white;">
                                                                    type
                                                                </th>
                                                                <th colspan="2"
                                                                    style="background-color: black;color: white;">
                                                                    Print247 Attributes
                                                                </th>


                                                            </tr>
                                                        @endif
                                                    @endforeach
                                                @else

                                                    <tr>
                                                        <td colspan="6">No Board Found!</td>
                                                    </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="machines" class="tab-pane fade in ">
                        <div class="row">
                            <div class="col-md-12">

                                <div class="panel panel-bordered">
                                    <div class="panel-body">


                                        <div class="table-responsive">
                                            <table id="" class="table table-hover example-table">
                                                <thead>
                                                <tr>

                                                    <th style="background-color: black;color: white;">
                                                        Print247 Id
                                                    </th>
                                                    <th style="background-color: black;color: white;">
                                                        Machine Name
                                                    </th>

                                                    <th colspan="2" style="background-color: black;color: white;">
                                                        Biotech Machines
                                                    </th>


                                                    {{--                                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(count($machines)>0)
                                                    @foreach($machines  as $machine)

                                                        <tr>
                                                            <td class="print247-machine-id">{{@$machine->id}}</td>
                                                            <td>{{@$machine->name}}</td>


                                                            <td colspan="2">
                                                                <select class="dropdown machine-dropdown select2">
                                                                    <option value="{{null}}">Select Biotech Machine
                                                                    </option>
                                                                    @foreach($biotech_machines as $bio_machine)

                                                                        <option value="{{$bio_machine['id']}}"
                                                                                @if(@$bio_machine['id']==$machine->biotech_id)  selected @endif>{{$bio_machine['name'].' '. $bio_machine['model']}}</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>

                                                    @endforeach
                                                @else

                                                    <tr>
                                                        <td colspan="6">No Board Found!</td>
                                                    </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                NO data Found!
            @endif


        </div>

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan


@section('javascript')

    <script>

        // $(document).ready(function () {
        //     $('.example-table').DataTable({
        //         "pageLength": 25
        //     });
        //
        //
        // });

    </script>

    <script>

        $(document).on('change', '.pattern-dropdown', function () {
            let val = $(this).val();

            let print247_material_id = $(this).closest('tr').find('.print247-material-id').text();


            console.log(print247_material_id)
            updatePatternBoard(val, print247_material_id, 'pattern');
        })
        $(document).on('change', '.board-dropdown', function () {

            let val = $(this).val();

            let print247_material_id = $(this).closest('tr').find('.print247-material-id').text();


            console.log(print247_material_id)
            updatePatternBoard(val, print247_material_id, 'board');
        })



        $(document).on('change', '.machine-dropdown', function () {
            let val = $(this).val();
            let print247_machine_id = $(this).closest('tr').find('.print247-machine-id').text();

            updatePatternBoard(val, print247_machine_id, 'machine');
        })

        function updatePatternBoard(changed_val, print247id, type) {
            var csrfToken = $('meta[name=csrf-token]').attr('content');
            var postData = {
                changed_val: changed_val,
                print247mat_id: print247id,
                type: type
            };

            $.ajax({
                type: 'POST',
                url: '/admin/sync/material/with/biotech',
                data: postData,
                headers: {
                    'X-CSRF-Token': csrfToken
                },
                success: function (response) {
                    // Handle successful response
                    if (response.data) {
                        // alert(response.message)
                    }

                },
                error: function (xhr, status, error) {
                    // Handle errors
                    console.error('Error:', error);
                    alert('Error submitting data!');
                }
            });

        }


        $(document).on('change', '.attribute-dropdown', function () {
            let val = $(this).val();

            let print247_attribute_id = $(this).closest('tr').find('.print247-material-id').text();

            console.log(print247_attribute_id)
            updateAttributeOption(val, print247_attribute_id, 'attribute');
        })

        $(document).on('change', '.attribute-option-dropdown', function () {
            let val = $(this).val();
            let print247_attribute_option_id = $(this).closest('tr').find('.print247-material-id').text();
            updateAttributeOption(val, print247_attribute_option_id, 'attribute_option');
        })

        $(document).on('change', '.attribute-option-dropdown', function () {
            let val = $(this).val();
            let print247_attribute_option_id = $(this).closest('tr').find('.print247-material-id').text();
            updateAttributeOption(val, print247_attribute_option_id, 'attribute_option');
        })

        function updateAttributeOption(changed_val, print247id, type) {

            var csrfToken = $('meta[name=csrf-token]').attr('content');
            var postData = {
                changed_val: changed_val,
                print247mat_id: print247id,
                type: type
            };

            $.ajax({
                type: 'POST',
                url: '/admin/sync/attibuteoption/with/biotech',
                data: postData,
                headers: {
                    'X-CSRF-Token': csrfToken
                },
                success: function (response) {
                    // Handle successful response
                    if (response.data) {
                        // alert(response.message)
                    }

                },
                error: function (xhr, status, error) {
                    // Handle errors
                    console.error('Error:', error);
                    alert('Error submitting data!');
                }
            });

        }


    </script>

@endsection
