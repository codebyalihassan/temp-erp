@extends('voyager::master')

@php($browse = new App\FinishingOption())
@can('browse',$browse)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Finishing Option
                </p>
                <a href="{{url('admin/finishing-options/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Create New Finishing Option</span>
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
    @endsection
    @section('content')
        <div class="container-fluid">
            <div class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <ul class="nav nav-tabs" id="myTab"
                                    style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                    {{--                                    @dd($all_types)--}}
                                    @foreach($data as $key => $items)
                                        @php($count = array_sum(array_map(function ($item){return count($item);},$items)))
                                        <li class="@if($key == "mylor_bag") active @endif" style="margin-right: 10px;">
                                            <a data-toggle="tab" href="#{{$key}}"
                                               style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                {{ucwords(str_replace("_"," ",$key))}}<span
                                                    style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$count}})</span>
                                            </a>
                                        </li>
                                    @endforeach
                                    <li class="set" style="margin-right: 10px;">
                                        <a data-toggle="tab" href="#set_attribute"
                                           style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;"><span style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;">Set Attribute</span>
                                        </a>
                                    </li>

                                </ul>
                                <div class="tab-content" >
                                    @foreach($data as $key => $items)
                                        <div id="{{$key}}" class="tab-pane fade in @if($key == "mylor_bag") active @endif">
                                            <div class="table-responsive">
                                                <table class="table table-hover" >
                                                    <thead>
                                                    <tr>
                                                        <th>Name</th>
                                                        <th>Children</th>
                                                        <th>Attribute</th>
                                                        <th>Type</th>
                                                        <th>Category</th>
                                                        <th>Select Type</th>
                                                        <th>Input</th>
                                                        <th>Action</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody >
                                                    @foreach($items as $attr_key => $inner_items)
                                                        <tr><td style="text-align: center;color: white;background-color: #221c1c;font-size: 20px;" colspan="8">{{ucwords(str_replace("_"," ",$attr_key))}}</td></tr>
                                                        @foreach($inner_items as $item)
                                                            <tr  >
                                                                <td>{{$item["name"]}}</td>
                                                                <td>
                                                                    @if(!empty($item["children"]))
                                                                        {{ implode(', ', $item["children"]) }}
                                                                    @elseif(!empty($item["p_finish_id"]))
                                                                        <span style="color:#64748b;">Child finish</span>
                                                                    @else
                                                                        —
                                                                    @endif
                                                                </td>
                                                                <td>{{ucfirst(str_replace('_', ' ', $item["attribute"]))}}</td>
                                                                <td>{{ucfirst(str_replace('_', ' ', $item["type"]))}}</td>
                                                                <td>
                                                                    <select class="select-project project-things" data-id="{{$item["id"]}}" onchange="changeFinishingCategory(this)">
                                                                        @if($item["category"] == null || $item["category"] == "")
                                                                            <option value=""></option>
                                                                        @endif
                                                                        @foreach($categories as $category_id => $category_name)
                                                                            <option value="{{$category_id}}"
                                                                                    @if($category_name == $item["category"]) selected @endif>{{$category_name}}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </td>
                                                                <td>{{ucfirst($item["select_type"])}}</td>
                                                                <td>{{$item["input"]}}</td>
                                                                <td class="no-sort no-click bread-actions">
{{--                                                                    @if(\Illuminate\Support\Facades\Auth::user()->hasRole('admin'))--}}
{{--                                                                        <form onsubmit="return confirm('Are you sure?');" action="{{url("admin/finishing-options/{$item["id"]}")}}" method="post">--}}
{{--                                                                            @csrf--}}
{{--                                                                            @method("DELETE")--}}
{{--                                                                            <button type="submit" title="Delete" class="btn btn-sm btn-danger pull-right delete">--}}
{{--                                                                                <i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">Delete</span>--}}
{{--                                                                            </button>--}}
{{--                                                                        </form>--}}
{{--                                                                    @endif--}}
                                                                    <a href="{{url('admin/finishing-options/'.$item["id"].'/edit')}}" title="Edit" class="btn btn-sm btn-primary pull-right edit">
                                                                        <i class="voyager-edit"></i> <span class="hidden-xs hidden-sm">Edit</span>
                                                                    </a>
                                                                    {{--                                                                <a href="{{url('admin/finishing-options/'.$item["id"])}}" title="View" class="btn btn-sm btn-warning pull-right view">--}}
                                                                    {{--                                                                    <i class="voyager-eye"></i> <span class="hidden-xs hidden-sm">View</span>--}}
                                                                    {{--                                                                </a>--}}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endforeach

                                    <div id="set_attribute" class="tab-pane fade in ">
                                        @foreach($data as $key => $items)
                                            <div class="row">
                                                <h3 style="padding: 10px;border: 1px solid black"><center>{{ ucfirst(str_replace('_', ' ', $key)) }}</center></h3>
                                                @foreach($items as $attr_key => $inner_items)
                                                    <h3>{{ ucfirst(str_replace('_', ' ', $attr_key)) }}</h3>
                                                    <ul class="sortableTable">
                                                        @foreach($inner_items as $single)
                                                            <li class="sortable" data-row-id="{{$single['id']}}" style="border: 1px solid black;padding: 5px;margin: 5px">{{ $single['name'] }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>






                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>
//         $(document).ready(function () {
//             $('.table').DataTable({
//                 "order": false,
//                 "pageLength": 25
// //                "order": [[ 3, "desc" ]]
//             });
//         });
    </script>
@stop
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drag and Drop Sortable Rows</title>
    <style>
        .sortable {
            cursor: move;
            /*padding: 20px;*/
            /*border: 2px solid black;*/
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

{{--<table id="sortableTable">--}}
{{--    <tbody>--}}
{{--    <tr class="sortable" data-row-id="1"><td >Row 1</td></tr>--}}
{{--    <tr class="sortable" data-row-id="2"><td>Row 2</td></tr>--}}
{{--    <tr class="sortable" data-row-id="3"><td >Row 3</td></tr>--}}
{{--    <tr class="sortable" data-row-id="4"><td >Row 4</td></tr>--}}
{{--    </tbody>--}}
{{--</table>--}}


<script>
    $(document).on('keyup','input',function (){
        var closestRow = $(this).closest('tr');
        var saveButton = closestRow.find('.saveBtn');
        saveButton.show();
    });


    $(document).on('click','.saveBtn',function (){
        var startup_price=$(this).closest('tr').find('.startup').val();
        var unit_price=$(this).closest('tr').find('.unit').val();
        var sheet_price=$(this).closest('tr').find('.sheet').val();
        var sqm_price=$(this).closest('tr').find('.sqm').val();
        var id=$(this).closest('tr').find('.startup').attr('data-id');
        var thiss=$(this);
        var postData = {
            id: id,
            csrf:csrfToken,
            startup_price:startup_price,
            unit_price:unit_price,
            sheet_price:sheet_price,
            sqm_price:sqm_price
            // Other data if needed
        }
        post_url(postData,thiss);

    });
    function post_url(postData,thiss){
        $.ajax({
            url: '/admin/update-finishes-value',
            type: 'POST',
            data:postData,
            success: function(response) {
                // Handle success
                var closestRow = thiss.closest('tr');
                var saveButton = closestRow.find('.saveBtn');
                saveButton.hide();            },
            error: function(xhr, status, error) {
                // Handle error
                console.error(error);
            }
        });

    }
</script>




<script>
    $(document).ready(function() {
        let dragStartIndex;

        const rows = document.querySelectorAll('.sortable');
        rows.forEach((item, index) => {
            item.draggable = true;
            item.addEventListener('dragstart', dragStart);
            item.addEventListener('dragenter', dragEnter);
            item.addEventListener('dragover', dragOver);
            item.addEventListener('dragleave', dragLeave);
            item.addEventListener('drop', dragDrop);
            item.addEventListener('dragend', dragEnd);
        });

        function dragStart() {
            dragStartIndex = $(this).index();
            console.log("dragstart",dragStartIndex);
        }

        function dragEnter(e) {
            e.preventDefault();
        }

        function dragOver(e) {
            e.preventDefault();
        }

        function dragLeave(e) {
            e.preventDefault();
        }

        function dragDrop(e) {
            e.preventDefault();
        }

        function dragEnd(e) {
            const dragEndIndex = this.rowIndex;
            const rows = this.closest('.sortableTable');

            const rowToMove = rows.children[dragStartIndex];

            // Calculate the position to drop the row
            const boundingClientRect = this.getBoundingClientRect();
            const offsetY = e.clientY - boundingClientRect.top;
            const dropPosition = offsetY / boundingClientRect.height;

            // Determine the reference row based on the drop position
            let referenceRow;
            if (dropPosition < 0.25) {
                referenceRow = rows.children[dragEndIndex];
            } else if (dropPosition > 0.75) {
                referenceRow = rows.children[dragEndIndex + 1];
            } else {
                // Center drop
                referenceRow = rows.children[dragEndIndex];
                rows.insertBefore(rowToMove, referenceRow);
                return; // Exit early as we've already placed the row in the center
            }

            // Insert the row at the calculated reference position
            rows.insertBefore(rowToMove, referenceRow);

            // Get the order of rows after the drop
            const newRowOrder = [];
            rows.querySelectorAll('.sortable').forEach((row) => {
                newRowOrder.push(row.dataset.rowId); // Assuming you have a data attribute 'data-row-id' with the row's ID
            });

            console.log('ok api hit');
            const string = newRowOrder.join('-');
            console.log(string); // Outputs: 1-2-3

            fetch('https://erp.print247.us/update-finishes-order?id='+string, {
                method: 'GET', // or 'PUT' if you're sending data to the server
                headers: {
                    // Add your headers here if needed
                }
            })
                .then(response => response.json())
                .then(data => console.log(data))
                .catch((error) => {
                    console.error('Error:', error);
                });
        }
        function dragdrop(e){

        }
    });


    function changeFinishingCategory(element){
        var id = element.getAttribute("data-id")
        const category_id = element.value
        if(id !== null && id !== undefined && id !== ""){
            $.ajax({
                url: '/admin/update-finishes-category',
                type: 'POST',
                data:{id:id,category_id:category_id},
                success: function(response) {
                    if(response.status === "success"){
                        toastr.success(response.message)
                    }else{
                        toastr.error(response.message)
                    }
                    console.log(response);
                },
                error: function(xhr, status, error) {
                    // Handle error
                    console.error(error);
                }
            })
        }

    }
</script>
