@extends('voyager::master')

@php  $generalorder=App\GeneralGatePass::first();

@endphp
@can('browse',$generalorder)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-6" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-data"></i>
                   Local Gate Pass
                </p>

                <a href="{{url('admin/general-gate-passes/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                </a>
            </div>
            <div class="col-md-6" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif

                    @if ($message = Session::get('danger'))
                        <div class="alert alert-danger alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        {{--@include('voyager::alerts')--}}
        <div class="row" >
            <div class="col-md-1"></div>
            <div class="col-md-10">

                <div class="panel panel-bordered">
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
                                        GP Number
                                    </th>
                                    <th style="width: 200px;">
                                       Order Name
                                    </th>
                                    <th>
                                        Date
                                    </th>


                                    <th>
                                       Factory
                                    </th>

                                    <th>
                                        Remarks
                                    </th>
                                    <th>
                                        Status
                                    </th>



                                    <th class="actions text-right">{{ __( 'voyager::generic.actions' ) }}</th>
                                </tr>
                                </thead>
                                <tbody>
{{--                                @if(count($items)>0)--}}
{{--                                    @foreach($items as $item)--}}

{{--                                        <tr id="myTable">--}}

{{--                                            <td>--}}
{{--                                                GP-{{ sprintf("%03d",@$item->id)  }}-{{date('m',strtotime($item->updated_at))}}--}}
{{--                                            </td>--}}

{{--                                            <td>--}}
{{--                                                @foreach($item->detail as $key => $name)--}}
{{--                                                    @if($key < 2)--}}
{{--                                                {{str_limit($name->item_name,20)}}--}}
{{--                                                    @endif--}}
{{--                                                @endforeach--}}
{{--                                                @if(count($item->detail) > 1)--}}
{{--                                                    etc...--}}
{{--                                                @endif--}}
{{--                                            </td>--}}
{{--                                            <td>--}}
{{--                                                {{@$item->created_at->format('d/m/Y')}}--}}
{{--                                            </td>--}}



{{--                                            <td>--}}
{{--                                                {{@$item->factory->name}}--}}
{{--                                            </td>--}}
{{--                                            --}}{{--<td>--}}
{{--                                                --}}{{--{{'Description'}}--}}
{{--                                            --}}{{--</td>--}}


{{--                                            <td>--}}
{{--                                                <a href="javascript:void(0)" data-toggle="popover" data-placement="bottom" data-content="{{@$item->remarks}}" style="text-decoration: none">--}}
{{--                                                    {{str_limit(@$item->remarks,30)}}--}}
{{--                                                </a>--}}
{{--                                            </td>--}}


{{--                                            <td>--}}
{{--                                                @if($item->approve == 'no')--}}
{{--                                                    <span style="font-weight: bold;color: red">{{"Pending Approval"}}</span>--}}
{{--                                                 @elseif($item->approve == 'yes')--}}
{{--                                                    <span style="font-weight: bold;color: green">{{"Approved"}}</span>--}}
{{--                                                @endif--}}
{{--                                                @if($item->status == 1)--}}
{{--                                                    <span style="font-weight: bold; color: green    ">{{"/Printed"}}</span>--}}

{{--                                                @endif--}}

{{--                                            </td>--}}



{{--                                            <td class="no-sort no-click text-right" id="bread-actions">--}}

{{--                                                <div class="btn-toolbar">--}}




{{--                                                    <a href='{{url("admin/general-gate-passes/$item->id")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-eye"></i> <span>View </span>--}}
{{--                                                    </a>--}}
{{--                                                    @if($item->approve == 'yes' )--}}
{{--                                                    <a href='{{url("admin/general-gate-passes/{$item->id}/print_view")}}' class="btn btn-success pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-edit"></i> <span>Print </span>--}}
{{--                                                    </a>--}}
{{--                                                    @endif--}}

{{--                                                    @if(Auth::user()->hasRole('admin') && $item->approve == 'no' ||  Auth::user()->hasRole('gm') && $item->approve == 'no' || Auth::user()->hasRole('ceo') && $item->approve == 'no' || Auth::user()->hasRole('operational_manager') && $item->approve == 'no'  )--}}

{{--                                                        <button type="button" class="btn pull-right btn-success" data-proid="{{$item->id}}" data-toggle="modal" data-target="#edit" data-whatever="@mdo" style="text-decoration: none; font-size: 12px;padding: 5px 7px"><i class="voyager-check"></i> <span>Approve </span>--}}
{{--                                                        </button>--}}
{{--                                                    @endif--}}

{{--                                                    @if(!Auth::user()->hasRole('admin')  && $item->approve == 'no' )--}}

{{--                                                            <a href='{{url("admin/general-gate-passes/{$item->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                                <i class="voyager-edit"></i> <span>Edit </span>--}}
{{--                                                            </a>--}}


{{--                                                        <button dataid="{{$item->id}}"class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                            <i class="voyager-trash"></i> <span>Delete</span>--}}
{{--                                                        </button>--}}



{{--                                                    @endif--}}



{{--                                                      @if(Auth::user()->hasRole('admin'))--}}


{{--                                                        <a href='{{url("admin/general-gate-passes/{$item->id}/edit")}}' class="btn btn-primary pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                            <i class="voyager-edit"></i> <span>Edit </span>--}}
{{--                                                        </a>--}}







{{--                                                    <button dataid="{{$item->id}}"class="btn btn-danger pull-right customBtn deleteCustom" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-trash"></i> <span>Delete</span>--}}
{{--                                                    </button>--}}

{{--                                                    <a href='{{url("admin/customers/{->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">--}}
{{--                                                        <i class="voyager-eye"></i> <span>View</span>--}}
{{--                                                    </a>--}}

{{--                                                @endif--}}

{{--                                                </div>--}}

{{--                                            </td>--}}
{{--                                        </tr>--}}
{{--                                    @endforeach--}}
{{--                                @endif--}}
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="myModal" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header" style="background-color:#FA2A00;color:#fff;">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" style="text-align: left"><i class="voyager-trash"></i>&nbsp;Are you sure you want to delete this Local GatePass ?</h4>
                </div>
                <div class="modal-footer">

                    <form action="{{url('admin/general-gate-passes/destroy')}}" method="post">
                        {{csrf_field()}}
                        {{method_field('DELETE')}}
                        <input type="hidden" name="deleteid" id="deleteid">
                        <button type="submit" class="btn btn-default pull-right" style="background-color:#FA2A00 ; color:#fff; border-color:#FA2A00;">Yes, Delete it!</button>
                        <button type="button" class="btn btn-default pull-right" data-dismiss="modal" >Close</button>

                    </form>
                </div>
            </div>

        </div>
    </div>
    <div class="modal fade" id="edit" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">&nbsp;Are you sure you want to Approve this Local GatePass ?</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form action="{{url('admin/general-gate-passes/approve')}}" method="post">
                        {{csrf_field()}}
                        {{method_field('post')}}
                        <input type="hidden"  name="proid" id="proid">
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn pull-right btn-primary">Yes, Approve it!</button>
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

@if(1)
@section('javascript')
    @else
@section('ajavascript')
    @endif
    <script>

       var oTable = $('#example').dataTable({

           dom: "<'row'<'col-xs-12'<'col-xs-6'l><'col-xs-6'p>>r>"+
               "<'row'<'col-xs-12't>>"+
               "<'row'<'col-xs-12'<'col-xs-6'i><'col-xs-6'p>>>",
            processing: true,
            serverSide: true,
           ajax: {
               url: '{{url('admin/general-gate-passes/data-table')}}',
               data: function (d) {
                   d.name = $('input[name=name]').val();
                   // d.email = $('input[name=email]').val();
               }
           },
            {{--ajax:'{{url('admin/general-gate-passes/data-table')}}',--}}
            columns: [

                {data:'gp_no', column:'gp_no'},
                {data:'order_name', column:'order_name'},
                {data:'Date', column:'Date'},
                {data:'factory.name', column:'factory.name'},
                {data:'remarks', column:'remarks'},
                {data:'status', column:'status'},
                {data:'action', column:'action'},
                {data:'factory.name', visible: false },
                // {data: 'detail.item_name', visible: false},
            ],
        })
       var myTable = $('#example').DataTable();


       $(document).on('input','#search-filter', function(e) {
           e.preventDefault();
           myTable.draw();
       });

       $(document).ready(function (){
           // setTimeout(function (){
               $(document).find('#example_length select').val('100').change()
               // $(document).find('#example_length select').trigger('change')
           // },1000)
       })
       $('#example_paginate').on('DOMNodeInserted', function(e) {
           var thiss = $(this)
           $(document).find('#example_paginate').empty()
           if($(document).find('.search-form').length == 0)
           {
               $(document).find('#example_paginate').closest('.col-xs-6').append('<form action="" class="search-form" id="search-form">\n' +
                   '                            <input type="text" name="name" class="form-control pull-right" id="search-filter">\n' +
                   '                        </form>')
           }

       });
       $(document).on('focus','#search-filter',function (){
           $(this).css('border','2px solid black');
       })
       $(document).on('blur','#search-filter',function (){
           $(this).css('border','');
       })


        // $(document).ready(function(){
        //     $("#myInput").on("keyup", function() {
        //         var value = $(this).val().toLowerCase();
        //         $("#myTable tr").filter(function() {
        //             $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        //         });
        //     });
        // });

        // window.addEventListener( "pageshow", function ( event ) {
        //     var historyTraversal = event.persisted ||
        //         ( typeof window.performance != "undefined" &&
        //             window.performance.navigation.type === 2 );
        //     if ( historyTraversal ) {
        //         // Handle page restore.
        //         window.location.reload();
        //     }




        // });
        $('#edit').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget) // Button that triggered the modal
            // var productname = button.data('productname') // Extract info from data-* attributes
            // var cartoon_qty = button.data('cartoon_qty') // Extract info from data-* attributes
            // var dozen = button.data('dozen') // Extract info from data-* attributes
            // var total_pcs = button.data('total_pcs') // Extract info from data-* attributes
            var proid = button.data('proid') // Extract info from data-* attributes


            var modal = $(this)
            // modal.find('.modal-body #productname').val(productname)
            // modal.find('.modal-body #cartoon_qty').val(cartoon_qty)
            // modal.find('.modal-body #dozen').val(dozen)
            // modal.find('.modal-body #total_pcs').val(total_pcs)
            modal.find('.modal-body #proid').val(proid)
        })
        $(document).ready(function() {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });})
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            // $('#example').DataTable( {
            //     "order": false,
            //     // "order": [[ 1, "desc" ]],
            //     "pageLength": 50
            //     // "order": [[ 1, "asc" ]]
            // } );
        } );
    </script>


    <script>
        $(document).ready(function(){

            $('[data-toggle="popover"]').popover();
        });
    </script>
@stop
